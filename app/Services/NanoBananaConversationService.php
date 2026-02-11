<?php

namespace App\Services;

use App\Models\NanoBananaConversation;
use App\Models\NanoBananaConversationTurn;
use App\Models\GeneratedImage;
use App\Models\ImageModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NanoBananaConversationService
{
    /**
     * Get or create a conversation
     *
     * @param string|null $conversationId
     * @param ImageModel $model
     * @return NanoBananaConversation
     */
    public function getOrCreateConversation(?string $conversationId, ImageModel $model): NanoBananaConversation
    {
        $user = Auth::user();

        // If conversation ID provided, try to load it
        if ($conversationId) {
            $conversation = NanoBananaConversation::where('conversation_id', $conversationId)
                ->where('user_id', $user->id)
                ->first();

            if ($conversation) {
                return $conversation;
            }

            // If not found, log warning and create new
            Log::warning('Conversation not found, creating new', [
                'conversation_id' => $conversationId,
                'user_id' => $user->id
            ]);
        }

        // Create new conversation
        $newConversationId = 'conv_' . $user->id . '_' . time() . '_' . Str::random(8);

        $conversation = NanoBananaConversation::create([
            'conversation_id' => $newConversationId,
            'user_id' => $user->id,
            'image_model_id' => $model->id,
            'model_identifier' => $model->model_identifier,
            'turn_count' => 0,
            'status' => 'active',
            'last_activity_at' => now(),
        ]);

        Log::info('New Nano Banana conversation created', [
            'conversation_id' => $newConversationId,
            'user_id' => $user->id,
            'model' => $model->name
        ]);

        return $conversation;
    }

    /**
     * Save a conversation turn (both user prompt and model response)
     *
     * @param NanoBananaConversation $conversation
     * @param string $userPrompt
     * @param array $modelResponseParts - Full API response parts (will be optimized before storage)
     * @param string $imageBase64 - Base64 of generated image (NOT stored - image is in Azure)
     * @param GeneratedImage $generatedImage
     * @param int $creditsUsed
     * @param array $requestParameters
     * @param int $referenceImagesCount
     * @param string|null $textResponse - AI text response (explanations, descriptions)
     * @param array|null $groundingSources - Google Search grounding sources
     * @return int Turn number
     */
    public function saveTurn(
        NanoBananaConversation $conversation,
        string $userPrompt,
        array $modelResponseParts,
        string $imageBase64,
        GeneratedImage $generatedImage,
        int $creditsUsed,
        array $requestParameters = [],
        int $referenceImagesCount = 0,
        ?string $textResponse = null,
        ?array $groundingSources = null
    ): int {
        return DB::transaction(function () use (
            $conversation,
            $userPrompt,
            $modelResponseParts,
            $generatedImage,
            $creditsUsed,
            $requestParameters,
            $referenceImagesCount,
            $textResponse,
            $groundingSources
        ) {
            // Increment turn count
            $turnNumber = $conversation->turn_count + 1;

            // Save user turn
            NanoBananaConversationTurn::create([
                'conversation_id' => $conversation->id,
                'turn_number' => $turnNumber,
                'role' => 'user',
                'prompt' => $userPrompt,
                'reference_images_count' => $referenceImagesCount,
                'request_parameters' => $requestParameters,
                'created_at' => now(),
            ]);

            // Optimize response parts for storage (remove heavy base64 data)
            $optimizedParts = $this->optimizePartsForStorage($modelResponseParts);

            // Save model turn (WITHOUT image_base64 - image is stored in Azure via generated_images)
            NanoBananaConversationTurn::create([
                'conversation_id' => $conversation->id,
                'turn_number' => $turnNumber,
                'role' => 'model',
                'generated_image_id' => $generatedImage->id,
                'full_response_parts' => $optimizedParts,
                // 'image_base64' is NOT stored - we reconstruct from Azure when needed
                'text_response' => $textResponse,
                'grounding_sources' => $groundingSources,
                'credits_used' => $creditsUsed,
                'request_parameters' => $requestParameters,
                'created_at' => now(),
            ]);

            // Update conversation metadata
            $conversation->update([
                'turn_count' => $turnNumber,
                'last_activity_at' => now(),
                'title' => $conversation->title ?: Str::limit($userPrompt, 80, '...'),
            ]);

            // Update generated image with conversation reference
            $generatedImage->update([
                'conversation_id' => $conversation->conversation_id,
                'conversation_turn' => $turnNumber,
                'is_conversational' => true,
            ]);

            Log::info('Conversation turn saved', [
                'conversation_id' => $conversation->conversation_id,
                'turn_number' => $turnNumber,
                'user_id' => $conversation->user_id,
            ]);

            return $turnNumber;
        });
    }

    /**
     * Build API-ready conversation history from database
     *
     * @param NanoBananaConversation $conversation
     * @return array
     */
    public function buildApiHistory(NanoBananaConversation $conversation): array
    {
        return $conversation->buildApiHistory();
    }

    /**
     * Build frontend-friendly conversation history (without heavy data)
     *
     * @param NanoBananaConversation $conversation
     * @return array
     */
    public function buildFrontendHistory(NanoBananaConversation $conversation): array
    {
        return $conversation->buildFrontendHistory();
    }

    /**
     * Get user's recent conversations
     *
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserConversations(int $limit = 20)
    {
        $user = Auth::user();

        return NanoBananaConversation::where('user_id', $user->id)
            ->with(['imageModel', 'latestTurn'])
            ->orderBy('last_activity_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Delete a conversation and all its turns
     *
     * @param string $conversationId
     * @return bool
     */
    public function deleteConversation(string $conversationId): bool
    {
        $user = Auth::user();

        $conversation = NanoBananaConversation::where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$conversation) {
            return false;
        }

        // Delete conversation (turns will cascade delete)
        // Note: generated_images are kept, just conversation reference is removed
        DB::transaction(function () use ($conversation) {
            // Remove conversation reference from generated images
            GeneratedImage::where('conversation_id', $conversation->conversation_id)
                ->update([
                    'conversation_id' => null,
                    'conversation_turn' => null,
                    'is_conversational' => false,
                ]);

            // Delete conversation (turns cascade)
            $conversation->delete();
        });

        Log::info('Conversation deleted', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id
        ]);

        return true;
    }

    /**
     * Archive old conversations (older than X days)
     *
     * @param int $daysOld
     * @return int Number of archived conversations
     */
    public function archiveOldConversations(int $daysOld = 30): int
    {
        return NanoBananaConversation::where('status', 'active')
            ->where('last_activity_at', '<', now()->subDays($daysOld))
            ->update(['status' => 'archived']);
    }

    /**
     * Reset conversation (clear all turns, restart from scratch)
     *
     * @param string $conversationId
     * @return bool
     */
    public function resetConversation(string $conversationId): bool
    {
        $user = Auth::user();

        $conversation = NanoBananaConversation::where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$conversation) {
            return false;
        }

        DB::transaction(function () use ($conversation) {
            // Delete all turns
            NanoBananaConversationTurn::where('conversation_id', $conversation->id)->delete();

            // Reset conversation
            $conversation->update([
                'turn_count' => 0,
                'title' => null,
                'status' => 'active',
                'last_activity_at' => now(),
            ]);

            // Remove conversation reference from generated images (keep images though)
            GeneratedImage::where('conversation_id', $conversation->conversation_id)
                ->update([
                    'conversation_id' => null,
                    'conversation_turn' => null,
                    'is_conversational' => false,
                ]);
        });

        Log::info('Conversation reset', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id
        ]);

        return true;
    }

    /**
     * Optimize response parts for database storage
     *
     * Gemini API returns response parts that may include:
     * - Text parts (keep as-is)
     * - Image parts with base64 data (replace with placeholder)
     * - Thought signatures (keep as-is - needed for multi-turn)
     *
     * We replace heavy base64 image data with a placeholder, then reconstruct
     * from the stored Azure image when building API history for next turn.
     *
     * @param array $parts Original response parts from Gemini API
     * @return array Optimized parts for storage (much smaller)
     */
    private function optimizePartsForStorage(array $parts): array
    {
        $optimized = [];

        // Log incoming parts structure for debugging
        Log::info('optimizePartsForStorage - incoming parts', [
            'parts_count' => count($parts),
            'parts_keys' => array_map(fn($p) => array_keys($p), $parts),
        ]);

        foreach ($parts as $index => $part) {
            if (isset($part['inlineData']) && isset($part['inlineData']['data'])) {
                // Replace heavy base64 data with a placeholder
                // Keep mimeType and thought_signature if present
                $optimizedPart = [
                    'inlineData' => [
                        'mimeType' => $part['inlineData']['mimeType'] ?? 'image/png',
                        '_placeholder' => true, // Marker to reconstruct later
                    ]
                ];

                // Preserve thought_signature if present (needed for multi-turn)
                // Note: thought_signature is at the part level, not inside inlineData
                if (isset($part['thought_signature'])) {
                    $optimizedPart['thought_signature'] = $part['thought_signature'];
                    Log::info('Found thought_signature at part level', ['index' => $index]);
                }

                // Also check for thoughtSignature (camelCase variant)
                if (isset($part['thoughtSignature'])) {
                    $optimizedPart['thought_signature'] = $part['thoughtSignature'];
                    Log::info('Found thoughtSignature (camelCase) at part level', ['index' => $index]);
                }

                $optimized[] = $optimizedPart;
            } else {
                // Keep text parts and other metadata as-is
                $optimized[] = $part;
            }
        }

        Log::info('optimizePartsForStorage - optimized parts', [
            'original_count' => count($parts),
            'optimized_count' => count($optimized),
            'optimized_structure' => array_map(fn($p) => array_keys($p), $optimized),
        ]);

        return $optimized;
    }
}
