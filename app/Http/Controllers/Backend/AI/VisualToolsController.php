<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use App\Models\VisualTool;
use App\Models\VisualToolExample;
use App\Models\ImageModel;
use App\Models\GeneratedImage;
use App\Models\SiteSettings;
use App\Services\NanoBananaConversationService;
use App\Traits\LogsImageGenerationErrors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use MicrosoftAzure\Storage\Blob\BlobRestProxy;
use MicrosoftAzure\Storage\Blob\Models\CreateBlockBlobOptions;

class VisualToolsController extends Controller
{
    use LogsImageGenerationErrors;
    /**
     * Show the Nano Visual Tools studio.
     */
    public function index()
    {
        $tools = VisualTool::active()->gallery()->orderBy('sort_order')->orderBy('name')->get();

        // Prepare tools data for JavaScript
        $toolsData = $tools->mapWithKeys(function($tool) {
            return [$tool->slug => [
                'id' => $tool->id,
                'name' => $tool->name,
                'slug' => $tool->slug,
                'description' => $tool->description,
                'prompt_required' => $tool->prompt_required,
                'prompt_placeholder' => $tool->prompt_placeholder,
                'default_prompt' => $tool->default_prompt,
                'image_uploads' => $tool->image_uploads,
                'features' => $tool->features,
                'credits_per_generation' => $tool->credits_per_generation,
                'category' => $tool->category,
                'preview_image' => $tool->preview_image,
            ]];
        });

        return view('backend.stable_edit.visual-tools', compact('tools', 'toolsData'));
    }

    /**
     * Fetch paginated images generated with a given visual tool for the current user.
     * Returns JSON for use in the Nano Visual Tools frontend.
     */
    public function images(Request $request)
    {
        $request->validate([
            'tool_id' => 'required|exists:visual_tools,id',
        ]);

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You must be logged in to view generated images.',
            ], 401);
        }

        $perPage = min((int) $request->input('per_page', 12), 50);
        $toolId = $request->input('tool_id');

        // Query images for this visual tool:
        // - Prefer JSON field visual_tool_id (new Nano Visual Tools)
        // - Also support legacy / direct tool_id column if it matches
        $images = GeneratedImage::where(function ($query) use ($toolId) {
                $query->where('generation_data->visual_tool_id', $toolId)
                      ->orWhere('tool_id', $toolId);
            })
            ->where('user_id', $user->id)
            ->latest()
            ->select(['id', 'image', 'prompt', 'model', 'resolution', 'downloads', 'favorites', 'generation_data', 'created_at'])
            ->paginate($perPage);

        // Shape a lightweight JSON payload for the frontend
        $mapped = collect($images->items())->map(function (GeneratedImage $image) {
            return [
                'id' => $image->id,
                'imageUrl' => $image->image_url,
                'prompt' => $image->prompt,
                'model' => $image->model,
                'resolution' => $image->resolution,
                'downloads' => $image->downloads ?? 0,
                'favorites' => $image->favorites ?? 0,
                'generation_data' => $image->generation_data,
                'created_at' => optional($image->created_at)->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $mapped,
            'current_page' => $images->currentPage(),
            'last_page' => $images->lastPage(),
            'per_page' => $images->perPage(),
            'total' => $images->total(),
        ]);
    }

    /**
     * Run a visual tool using Nano Banana (Gemini) to generate image.
     * Builds the prompt from tool features and optional prefix text.
     */
    public function run(Request $request)
    {
        $request->validate([
            'tool'         => 'required|string|max:100',
            'tool_id'      => 'required|exists:visual_tools,id',
            'prefix_text'  => 'nullable|string|max:500',
            'features'     => 'nullable|json',
            'prompt'       => 'nullable|string|max:5000', // Keep for backward compatibility
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You must be logged in to use visual tools.',
            ], 401);
        }

        try {
            // Get the tool configuration
            $tool = VisualTool::findOrFail($request->input('tool_id'));

            // Get Gemini model for Nano Banana
            $imageModel = ImageModel::where('model_identifier', 'gemini-2.5-flash-image')
                ->where('is_active', true)
                ->first();

            if (!$imageModel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nano Banana model is not available.',
                ], 500);
            }

            // Build prompt from features
            $features = json_decode($request->input('features', '{}'), true);
            $promptParts = [];

            // Add optional prefix text (e.g., "Change color to")
            if ($prefixText = trim($request->input('prefix_text', ''))) {
                $promptParts[] = $prefixText;
            }

            // Add default prompt from tool if exists
            if ($tool->default_prompt) {
                $promptParts[] = $tool->default_prompt;
            }

            // Concatenate feature values to build the prompt
            if (!empty($features) && is_array($features)) {
                foreach ($features as $featureName => $featureValue) {
                    if (!empty($featureValue)) {
                        // Find the feature configuration to get the label
                        $featureConfig = collect($tool->features)->firstWhere('name', $featureName);
                        $label = $featureConfig['label'] ?? ucwords(str_replace('_', ' ', $featureName));

                        $promptParts[] = "{$label}: {$featureValue}";
                    }
                }
            }

            // Build final prompt
            $finalPrompt = !empty($promptParts)
                ? implode(', ', $promptParts)
                : ($request->input('prompt') ?: 'Generate a beautiful image');

            // Handle reference images from uploads
            $referenceImages = [];
            $imageUploads = $tool->image_uploads ?? [];

            foreach ($imageUploads as $upload) {
                $uploadName = $upload['name'];
                if ($request->hasFile($uploadName)) {
                    $file = $request->file($uploadName);

                    // Validate file size if max_size is set
                    if (isset($upload['max_size']) && $file->getSize() > $upload['max_size']) {
                        return response()->json([
                            'success' => false,
                            'message' => "File {$upload['label']} exceeds maximum size of " .
                                        round($upload['max_size'] / 1024 / 1024, 2) . " MB",
                        ], 422);
                    }

                    // Convert to base64 for API
                    $imageData = base64_encode(file_get_contents($file->getRealPath()));
                    $mimeType = $file->getMimeType();

                    $referenceImages[] = [
                        'inlineData' => [
                            'mimeType' => $mimeType,
                            'data' => $imageData
                        ]
                    ];
                }
            }

            // Check for required images
            foreach ($imageUploads as $upload) {
                if (($upload['required'] ?? false)) {
                    $uploadName = $upload['name'];
                    if (!$request->hasFile($uploadName)) {
                        return response()->json([
                            'success' => false,
                            'message' => "Please upload {$upload['label']} (required)",
                        ], 422);
                    }
                }
            }

            // Check credits
            $creditsRequired = $tool->credits_per_generation ?? $imageModel->credits_per_image;
            if ($user->credits_left < $creditsRequired) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient credits. Required: {$creditsRequired}, You have: {$user->credits_left}",
                ], 403);
            }

            // Get Gemini API key
            $apiKey = env('GEMINI_API_KEY');
            if (!$apiKey) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gemini API key not configured',
                ], 500);
            }

            // Initialize Nano Banana service
            $conversationService = new NanoBananaConversationService();

            // Create or get conversation (create new for each tool run)
            $conversation = $conversationService->getOrCreateConversation(null, $imageModel);

            // Build API history from conversation
            $contents = $conversationService->buildApiHistory($conversation);

            // Build user prompt parts
            $userParts = [['text' => $finalPrompt]];

            // Add reference images if any
            foreach ($referenceImages as $refImage) {
                $userParts[] = $refImage;
            }

            // Add user message to contents
            $contents[] = ['role' => 'user', 'parts' => $userParts];

            // Build generation config
            $aspectRatio = $features['aspect_ratio'] ?? '16:9';
            $generationConfig = [
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => [
                    'aspectRatio' => $aspectRatio
                ]
            ];

            // Add image size if specified
            if (isset($features['image_size'])) {
                $generationConfig['imageConfig']['imageSize'] = $features['image_size'];
            }

            // Build request body
            $requestBody = [
                'contents' => $contents,
                'generationConfig' => $generationConfig
            ];

            // Add safety settings
            $safetyLevel = $features['safety_level'] ?? 'moderate';
            $threshold = match($safetyLevel) {
                'strict' => 'BLOCK_LOW_AND_ABOVE',
                'moderate' => 'BLOCK_MEDIUM_AND_ABOVE',
                'permissive' => 'BLOCK_ONLY_HIGH',
                default => 'BLOCK_MEDIUM_AND_ABOVE'
            };

            $requestBody['safetySettings'] = [
                ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => $threshold],
                ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => $threshold],
                ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => $threshold],
                ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => $threshold],
            ];

            // Add Google Search grounding if enabled and model supports it
            if (($features['enable_google_search'] ?? false) && $imageModel->model_identifier === 'gemini-3-pro-image-preview') {
                $requestBody['tools'] = [
                    ['googleSearch' => new \stdClass()]
                ];
            }

            // Make API call to Gemini
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$imageModel->model_identifier}:generateContent";

            $response = Http::timeout(120)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, $requestBody);

            if (!$response->successful()) {
                $errorBody = $response->body();
                $errorData = $response->json();
                
                // Log error to database
                $this->logImageGenerationError(
                    'API_ERROR',
                    'Nano Banana API request failed: ' . $errorBody,
                    [
                        'model' => $imageModel->model_identifier,
                        'provider' => 'Google Gemini',
                        'prompt' => $finalPrompt,
                        'resolution' => $aspectRatio,
                        'request_data' => $requestBody,
                        'response_data' => $errorData,
                        'http_status_code' => $response->status(),
                        'endpoint' => $endpoint,
                    ]
                );
                
                Log::error('Nano Banana API error', [
                    'status' => $response->status(),
                    'body' => $errorBody,
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'API request failed: ' . $errorBody,
                ], 500);
            }

            // Process response
            $responseData = $response->json();
            $candidates = $responseData['candidates'] ?? [];

            if (empty($candidates)) {
                // Log error to database
                $this->logImageGenerationError(
                    'NO_RESPONSE_ERROR',
                    'No candidates returned from AI response',
                    [
                        'model' => $imageModel->model_identifier,
                        'provider' => 'Google Gemini',
                        'prompt' => $finalPrompt,
                        'resolution' => $aspectRatio,
                        'request_data' => $requestBody,
                        'response_data' => $responseData,
                        'endpoint' => $endpoint,
                    ]
                );
                
                return response()->json([
                    'success' => false,
                    'message' => 'No response from AI',
                ], 500);
            }

            $candidate = $candidates[0];
            $parts = $candidate['content']['parts'] ?? [];

            // Extract image, text response, and grounding sources
            $mainImageBase64 = null;
            $textResponse = null;
            $textParts = [];
            $groundingSources = [];

            foreach ($parts as $part) {
                // Extract main image (not thought signature)
                if (isset($part['inlineData']['data']) && !isset($part['thought'])) {
                    if (!$mainImageBase64) {
                        $mainImageBase64 = $part['inlineData']['data'];
                    }
                }
                // Extract text response
                if (isset($part['text']) && !isset($part['thought'])) {
                    $textParts[] = $part['text'];
                }
            }

            if (!empty($textParts)) {
                $textResponse = implode("\n\n", $textParts);
            }

            // Extract grounding metadata if present
            if (isset($candidate['groundingMetadata']['groundingChunks'])) {
                foreach ($candidate['groundingMetadata']['groundingChunks'] as $chunk) {
                    if (isset($chunk['web'])) {
                        $groundingSources[] = [
                            'title' => $chunk['web']['title'] ?? 'Source',
                            'url' => $chunk['web']['uri'] ?? '#',
                        ];
                    }
                }
            }

            if (!$mainImageBase64) {
                // Log error to database
                $this->logImageGenerationError(
                    'NO_IMAGE_GENERATED',
                    'API response received but no image data found in response',
                    [
                        'model' => $imageModel->model_identifier,
                        'provider' => 'Google Gemini',
                        'prompt' => $finalPrompt,
                        'resolution' => $aspectRatio,
                        'request_data' => $requestBody,
                        'response_data' => $responseData,
                        'endpoint' => $endpoint,
                    ]
                );
                
                return response()->json([
                    'success' => false,
                    'message' => 'No image generated',
                ], 500);
            }

            // Decode and save image to Azure
            $imageBinary = base64_decode($mainImageBase64);
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $containerName = config('filesystems.disks.azure.container');
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');

            // Process image with watermark if available
            try {
                $sourceImage = Image::make($imageBinary);
                $siteSettings = SiteSettings::find(1);

                if ($siteSettings && $siteSettings->watermark) {
                    $watermarkPath = config('filesystems.disks.azure.url') . $containerName . '/' . $siteSettings->watermark;
                    try {
                        $watermark = Image::make($watermarkPath);
                        $sourceImage->insert($watermark, 'bottom-right', 10, 10);
                    } catch (\Exception $e) {
                        Log::warning('Failed to apply watermark: ' . $e->getMessage());
                        // Not critical, continue without watermark
                    }
                }

                $compressedImage = $sourceImage->encode('png', 90);
                $imageName = "generated-images/visual-tool-{$tool->slug}-{$userName}-{$timestamp}.png";

                try {
                    $blobClient->createBlockBlob($containerName, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
                } catch (\Exception $e) {
                    // Log Azure upload error
                    $this->logImageGenerationError(
                        'UPLOAD_ERROR',
                        'Failed to upload image to Azure Blob Storage: ' . $e->getMessage(),
                        [
                            'model' => $imageModel->model_identifier,
                            'provider' => 'Google Gemini',
                            'prompt' => $finalPrompt,
                            'resolution' => $aspectRatio,
                            'endpoint' => 'Azure Blob Storage',
                        ]
                    );
                    
                    throw $e; // Re-throw to be caught by outer catch
                }
            } catch (\Exception $e) {
                // Log image processing error
                if (strpos($e->getMessage(), 'Azure') === false) {
                    $this->logImageGenerationError(
                        'PROCESSING_ERROR',
                        'Failed to process image: ' . $e->getMessage(),
                        [
                            'model' => $imageModel->model_identifier,
                            'provider' => 'Google Gemini',
                            'prompt' => $finalPrompt,
                            'resolution' => $aspectRatio,
                        ]
                    );
                }
                
                throw $e; // Re-throw to be caught by outer catch
            }

            // Save to database with generation data
            // We also set tool_id to the visual tool's id so you can filter
            // directly by the tool_id column in generated_images.
            $generatedImage = GeneratedImage::create([
                'image' => $imageName,
                'user_id' => $user->id,
                'tool_id' => $tool->id,
                'prompt' => $finalPrompt,
                'model' => $imageModel->model_identifier,
                'resolution' => $aspectRatio,
                'conversation_id' => $conversation->conversation_id,
                'is_conversational' => true,
                'generation_data' => [
                    'visual_tool_id' => $tool->id,
                    'tool_name' => $tool->name,
                    'tool_slug' => $tool->slug,
                    'aspect_ratio' => $aspectRatio,
                    'features' => $features,
                    'provider' => 'Google Gemini',
                ],
            ]);

            // Save conversation turn
            $conversationService->saveTurn(
                $conversation,
                $finalPrompt,
                $parts,
                $mainImageBase64,
                $generatedImage,
                $creditsRequired,
                [
                    'tool_id' => $tool->id,
                    'tool_slug' => $tool->slug,
                    'aspect_ratio' => $aspectRatio,
                    'features' => $features,
                ],
                count($referenceImages),
                $textResponse,
                !empty($groundingSources) ? $groundingSources : null
            );

            // Deduct credits
            deductUserTokensAndCredits(0, $creditsRequired);
            logActivity('Visual Tool', "Generated image using {$tool->name}");

            // Build image URL
            $baseUrl = rtrim(config('filesystems.disks.azure.url'), '/');
            $imageUrl = "{$baseUrl}/{$containerName}/{$imageName}";

            return response()->json([
                'success' => true,
                'image_url' => $imageUrl,
                'text_response' => $textResponse,
                'grounding_sources' => $groundingSources,
                'conversation_id' => $conversation->conversation_id,
                'credits_used' => $creditsRequired,
                'image_data' => [
                    'id' => $generatedImage->id,
                    'prompt' => $generatedImage->prompt,
                    'model' => $generatedImage->model,
                    'resolution' => $generatedImage->resolution,
                    'downloads' => $generatedImage->downloads ?? 0,
                    'favorites' => $generatedImage->favorites ?? 0,
                    'generation_data' => $generatedImage->generation_data,
                    'created_at' => $generatedImage->created_at->toISOString(),
                ],
            ]);

        } catch (\Exception $e) {
            // Get tool and model info if available
            $tool = null;
            $imageModel = null;
            $finalPrompt = null;
            $aspectRatio = null;
            
            try {
                $tool = VisualTool::find($request->input('tool_id'));
                $imageModel = ImageModel::where('model_identifier', 'gemini-2.5-flash-image')
                    ->where('is_active', true)
                    ->first();
                
                // Try to build prompt if possible
                $features = json_decode($request->input('features', '{}'), true);
                $promptParts = [];
                if ($prefixText = trim($request->input('prefix_text', ''))) {
                    $promptParts[] = $prefixText;
                }
                if ($tool && $tool->default_prompt) {
                    $promptParts[] = $tool->default_prompt;
                }
                $finalPrompt = !empty($promptParts) 
                    ? implode(', ', $promptParts) 
                    : ($request->input('prompt') ?: 'Generate a beautiful image');
                $aspectRatio = $features['aspect_ratio'] ?? '16:9';
            } catch (\Exception $contextError) {
                // Ignore context errors
            }
            
            // Log error to database
            $this->logImageGenerationError(
                $this->extractErrorType($e),
                $this->extractErrorMessage($e),
                [
                    'model' => $imageModel ? $imageModel->model_identifier : 'unknown',
                    'provider' => 'Google Gemini',
                    'prompt' => $finalPrompt ?? $request->input('prompt'),
                    'resolution' => $aspectRatio ?? null,
                    'tool_id' => $request->input('tool_id'),
                    'tool_name' => $tool ? $tool->name : null,
                    'request_data' => [
                        'tool' => $request->input('tool'),
                        'features' => $request->input('features'),
                    ],
                ]
            );
            
            Log::error('Visual Tool Run Error: ' . $e->getMessage(), [
                'tool_id' => $request->input('tool_id'),
                'user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while generating the image: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Regenerate variations of an existing Nano Visual Tools image using Nano Banana.
     * Uses the original image as a reference plus user-provided modification options.
     */
    public function regenerate(Request $request)
    {
        set_time_limit(240);

        // Allow a lightweight demo mode that returns static images without
        // calling the external API or touching credits. You can toggle this
        // via the request AND an app config flag. Default is OFF now.
        $isDemo = $request->boolean('demo') && (bool) config('app.nano_visual_regenerate_demo', false);

        $rules = [
            'modification_prompt' => 'nullable|string|max:1000',
            'layout_change'       => 'sometimes|boolean',
            'style_change'        => 'sometimes|boolean',
            'color_change'        => 'sometimes|boolean',
            'lighting_change'     => 'sometimes|boolean',
            'detail_enhance'      => 'sometimes|boolean',
            'count'               => 'nullable|integer|min:1|max:3',
        ];

        if ($isDemo) {
            $rules['image_id'] = 'nullable|integer';
            $rules['demo'] = 'sometimes|boolean';
        } else {
            $rules['image_id'] = 'required|exists:generated_images,id';
        }

        $request->validate($rules);

        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'You must be logged in to regenerate images.',
            ], 401);
        }

        // In demo mode we short-circuit and return a few static demo images.
        if ($isDemo) {
            return $this->demoRegenerateResponse($request);
        }

        try {
            $sourceImage = GeneratedImage::findOrFail($request->input('image_id'));

            if ($sourceImage->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to regenerate this image.',
                ], 403);
            }

            $generationData = $sourceImage->generation_data ?? [];
            $visualToolId = $generationData['visual_tool_id'] ?? $generationData['tool_id'] ?? null;

            if (!$visualToolId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot determine the visual tool for this image.',
                ], 400);
            }

            $tool = VisualTool::findOrFail($visualToolId);
            $imageModel = $this->getImageModel();

            if (!$imageModel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nano Banana model is not available.',
                ], 500);
            }

            $count = max(1, min(3, (int) $request->input('count', 1)));
            $creditsPerVariation = $tool->credits_per_generation ?? $imageModel->credits_per_image;
            $totalCreditsRequired = $creditsPerVariation * $count;

            if ($user->credits_left < $totalCreditsRequired) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient credits. Required: {$totalCreditsRequired}, You have: {$user->credits_left}",
                ], 403);
            }

            $finalPrompt = $this->buildRegenerationPrompt($sourceImage, $request);
            $aspectRatio = $generationData['aspect_ratio'] ?? $sourceImage->resolution ?? '16:9';
            $referenceImages = $this->loadReferenceImage($sourceImage);

            $conversationService = new NanoBananaConversationService();
            $conversation = $conversationService->getOrCreateConversation($sourceImage->conversation_id, $imageModel);
            $contents = $conversationService->buildApiHistory($conversation);

            $generatedVariations = [];
            $totalCreditsUsed = 0;

            for ($i = 0; $i < $count; $i++) {
                $variation = $this->generateVariation(
                    $i + 1,
                    $finalPrompt,
                    $referenceImages,
                    $contents,
                    $aspectRatio,
                    $imageModel,
                    $tool,
                    $sourceImage,
                    $generationData,
                    $request,
                    $user,
                    $conversation,
                    $conversationService,
                    $creditsPerVariation
                );

                if (!$variation['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => $variation['message'] ?? 'An error occurred during regeneration',
                    ], 500);
                }

                $totalCreditsUsed += $creditsPerVariation;
                $generatedVariations[] = $variation['data'];
            }

            if ($totalCreditsUsed > 0) {
                deductUserTokensAndCredits(0, $totalCreditsUsed);
            }
            logActivity('Visual Tool', "Regenerated {$count} variation(s) using {$tool->name}");

            return response()->json([
                'success' => true,
                'images' => $generatedVariations,
                'credits_used' => $totalCreditsUsed,
            ]);
        } catch (\Exception $e) {
            $this->logImageGenerationError(
                $this->extractErrorType($e),
                $this->extractErrorMessage($e),
                [
                    'provider' => 'Google Gemini',
                    'regeneration' => true,
                    'image_id' => $request->input('image_id'),
                ]
            );

            Log::error('Visual Tool Regeneration Error: ' . $e->getMessage(), [
                'image_id' => $request->input('image_id'),
                'user_id' => $user->id ?? null,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while regenerating the image: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Demo response for regeneration – returns static example images without
     * hitting external APIs or using credits.
     */
    private function demoRegenerateResponse(Request $request)
    {
        $count = max(1, min(3, (int) $request->input('count', 1)));

        $images = [];
        $prompt = $request->input('modification_prompt') ?: 'Demo regenerated variation';
        $nowIso = now()->toISOString();

        for ($i = 1; $i <= $count; $i++) {
            // Simple placeholder images from a public source – adjust to any
            // internal demo URLs you prefer.
            $imageUrl = "https://picsum.photos/seed/nano-visual-demo-{$i}/1024/576";

            $images[] = [
                'image_url' => $imageUrl,
                'image_data' => [
                    'id' => $i,
                    'prompt' => "{$prompt} #{$i}",
                    'model' => 'Demo-Model',
                    'resolution' => '16:9',
                    'downloads' => 0,
                    'favorites' => 0,
                    'generation_data' => [
                        'provider' => 'Demo',
                        'regeneration_demo' => true,
                    ],
                    'created_at' => $nowIso,
                ],
                'text_response' => "Demo text response for variation #{$i}.",
            ];
        }

        return response()->json([
            'success' => true,
            'images' => $images,
            'credits_used' => 0,
        ]);
    }

    /**
     * Get the active Gemini image model.
     */
    private function getImageModel(): ?ImageModel
    {
        return ImageModel::where('model_identifier', 'gemini-2.5-flash-image')
            ->where('is_active', true)
            ->first();
    }

    /**
     * Build the regeneration prompt from source image and modification options.
     */
    private function buildRegenerationPrompt(GeneratedImage $sourceImage, Request $request): string
    {
        $basePrompt = $sourceImage->prompt ?: 'Generate a beautiful image';
        $modifications = [];

        $modificationPrompt = trim($request->input('modification_prompt', ''));
        if ($modificationPrompt !== '') {
            $modifications[] = $modificationPrompt;
        }

        if ($request->boolean('layout_change')) {
            $modifications[] = 'Adjust the overall layout and composition of the scene';
        }
        if ($request->boolean('style_change')) {
            $modifications[] = 'Apply a different artistic style while keeping the core subject';
        }
        if ($request->boolean('color_change')) {
            $modifications[] = 'Modify the color palette and tones for a fresh look';
        }
        if ($request->boolean('lighting_change')) {
            $modifications[] = 'Change the lighting and shadows to a new mood';
        }
        if ($request->boolean('detail_enhance')) {
            $modifications[] = 'Enhance fine details, textures, and overall sharpness';
        }

        if (empty($modifications)) {
            return $basePrompt;
        }

        return $basePrompt . '. ' . implode('. ', $modifications);
    }

    /**
     * Load and prepare the reference image from Azure.
     */
    private function loadReferenceImage(GeneratedImage $sourceImage): array
    {
        $containerName = config('filesystems.disks.azure.container');
        $baseUrl = rtrim(config('filesystems.disks.azure.url'), '/');
        $imagePath = ltrim($sourceImage->image, '/');
        $sourceImageUrl = "{$baseUrl}/{$containerName}/{$imagePath}";

        $imageResponse = Http::timeout(60)->get($sourceImageUrl);
        if (!$imageResponse->successful()) {
            $this->logImageGenerationError(
                'REFERENCE_IMAGE_ERROR',
                'Failed to load reference image from Azure for regeneration',
                [
                    'image_url' => $sourceImageUrl,
                    'generated_image_id' => $sourceImage->id,
                ]
            );

            throw new \RuntimeException('Could not load the original image for regeneration.');
        }

        $referenceBinary = $imageResponse->body();
        $referenceBase64 = base64_encode($referenceBinary);

        $extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            'gif'         => 'image/gif',
            default       => 'image/png',
        };

        return [[
            'inlineData' => [
                'mimeType' => $mimeType,
                'data' => $referenceBase64,
            ],
        ]];
    }

    /**
     * Generate a single variation of the image.
     */
    private function generateVariation(
        int $variationNumber,
        string $finalPrompt,
        array $referenceImages,
        array $contents,
        string $aspectRatio,
        ImageModel $imageModel,
        VisualTool $tool,
        GeneratedImage $sourceImage,
        array $generationData,
        Request $request,
        $user,
        $conversation,
        NanoBananaConversationService $conversationService,
        int $creditsPerVariation
    ): array {
        $userParts = [['text' => $finalPrompt]];
        foreach ($referenceImages as $refImage) {
            $userParts[] = $refImage;
        }

        $contentsForRequest = $contents;
        $contentsForRequest[] = ['role' => 'user', 'parts' => $userParts];

        $requestBody = $this->buildRegenerationRequestBody($contentsForRequest, $aspectRatio);
        $apiKey = env('GEMINI_API_KEY');

        if (!$apiKey) {
            return [
                'success' => false,
                'message' => 'Gemini API key not configured',
                'data' => null,
            ];
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$imageModel->model_identifier}:generateContent";
        $response = Http::timeout(120)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $apiKey,
            ])
            ->post($endpoint, $requestBody);

        if (!$response->successful()) {
            $errorBody = $response->body();
            $this->logImageGenerationError(
                'API_ERROR',
                'Nano Banana regeneration API request failed: ' . $errorBody,
                [
                    'model' => $imageModel->model_identifier,
                    'provider' => 'Google Gemini',
                    'prompt' => $finalPrompt,
                    'resolution' => $aspectRatio,
                    'http_status_code' => $response->status(),
                ]
            );

            return [
                'success' => false,
                'message' => 'Regeneration API request failed: ' . $errorBody,
                'data' => null,
            ];
        }

        $responseData = $response->json();
        $candidates = $responseData['candidates'] ?? [];

        if (empty($candidates)) {
            $this->logImageGenerationError(
                'NO_RESPONSE_ERROR',
                'No candidates returned from AI response (regeneration)',
                [
                    'model' => $imageModel->model_identifier,
                    'provider' => 'Google Gemini',
                    'prompt' => $finalPrompt,
                ]
            );

            return [
                'success' => false,
                'message' => 'No response from AI during regeneration',
                'data' => null,
            ];
        }

        $candidate = $candidates[0];
        $parts = $candidate['content']['parts'] ?? [];
        $extracted = $this->extractImageAndText($parts);

        if (!$extracted['image']) {
            $this->logImageGenerationError(
                'NO_IMAGE_GENERATED',
                'API response received but no image data found in regeneration response',
                [
                    'model' => $imageModel->model_identifier,
                    'provider' => 'Google Gemini',
                    'prompt' => $finalPrompt,
                ]
            );

            return [
                'success' => false,
                'message' => 'No image generated during regeneration',
                'data' => null,
            ];
        }

        $savedImage = $this->saveRegeneratedImage(
            $extracted['image'],
            $variationNumber,
            $tool,
            $user,
            $finalPrompt,
            $aspectRatio,
            $imageModel,
            $conversation,
            $sourceImage,
            $generationData,
            $request
        );

        $conversationService->saveTurn(
            $conversation,
            $finalPrompt,
            $parts,
            $extracted['image'],
            $savedImage,
            $creditsPerVariation,
            [
                'tool_id' => $tool->id,
                'tool_slug' => $tool->slug,
                'aspect_ratio' => $aspectRatio,
                'regenerated_from' => $sourceImage->id,
            ],
            1,
            $extracted['text'],
            null
        );

        $containerName = config('filesystems.disks.azure.container');
        $imageBaseUrl = rtrim(config('filesystems.disks.azure.url'), '/');
        $imageUrl = "{$imageBaseUrl}/{$containerName}/{$savedImage->image}";

        return [
            'success' => true,
            'data' => [
                'image_url' => $imageUrl,
                'image_data' => [
                    'id' => $savedImage->id,
                    'prompt' => $savedImage->prompt,
                    'model' => $savedImage->model,
                    'resolution' => $savedImage->resolution,
                    'downloads' => $savedImage->downloads ?? 0,
                    'favorites' => $savedImage->favorites ?? 0,
                    'generation_data' => $savedImage->generation_data,
                    'created_at' => $savedImage->created_at->toISOString(),
                ],
                'text_response' => $extracted['text'],
            ],
        ];
    }

    /**
     * Build the request body for regeneration API call.
     */
    private function buildRegenerationRequestBody(array $contents, string $aspectRatio): array
    {
        $generationConfig = [
            'responseModalities' => ['TEXT', 'IMAGE'],
            'imageConfig' => [
                'aspectRatio' => $aspectRatio,
            ],
        ];

        $threshold = 'BLOCK_MEDIUM_AND_ABOVE';
        $safetySettings = [
            ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => $threshold],
            ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => $threshold],
            ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => $threshold],
            ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => $threshold],
        ];

        return [
            'contents' => $contents,
            'generationConfig' => $generationConfig,
            'safetySettings' => $safetySettings,
        ];
    }

    /**
     * Extract image and text from API response parts.
     */
    private function extractImageAndText(array $parts): array
    {
        $mainImageBase64 = null;
        $textParts = [];

        foreach ($parts as $part) {
            if (isset($part['inlineData']['data']) && !isset($part['thought'])) {
                if (!$mainImageBase64) {
                    $mainImageBase64 = $part['inlineData']['data'];
                }
            }
            if (isset($part['text']) && !isset($part['thought'])) {
                $textParts[] = $part['text'];
            }
        }

        $textResponse = !empty($textParts) ? implode("\n\n", $textParts) : null;

        return [
            'image' => $mainImageBase64,
            'text' => $textResponse,
        ];
    }

    /**
     * Save the regenerated image to Azure and database.
     */
    private function saveRegeneratedImage(
        string $mainImageBase64,
        int $variationNumber,
        VisualTool $tool,
        $user,
        string $finalPrompt,
        string $aspectRatio,
        ImageModel $imageModel,
        $conversation,
        GeneratedImage $sourceImage,
        array $generationData,
        Request $request
    ): GeneratedImage {
        $imageBinary = base64_decode($mainImageBase64);
        $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
        $containerName = config('filesystems.disks.azure.container');

        $userName = Str::slug($user->name);
        $timestamp = now()->format('YmdHis');
        $imageName = "generated-images/visual-tool-{$tool->slug}-{$userName}-{$timestamp}-var{$variationNumber}.png";

        try {
            $source = Image::make($imageBinary);
            $siteSettings = SiteSettings::find(1);

            if ($siteSettings && $siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $containerName . '/' . $siteSettings->watermark;
                try {
                    $watermark = Image::make($watermarkPath);
                    $source->insert($watermark, 'bottom-right', 10, 10);
                } catch (\Exception $e) {
                    Log::warning('Failed to apply watermark on regenerated image: ' . $e->getMessage());
                }
            }

            $compressedImage = $source->encode('png', 90);
            $blobClient->createBlockBlob($containerName, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
        } catch (\Exception $e) {
            $this->logImageGenerationError(
                'UPLOAD_ERROR',
                'Failed to upload regenerated image to Azure Blob Storage: ' . $e->getMessage(),
                [
                    'model' => $imageModel->model_identifier,
                    'provider' => 'Google Gemini',
                    'prompt' => $finalPrompt,
                    'resolution' => $aspectRatio,
                ]
            );

            throw $e;
        }

        return GeneratedImage::create([
            'image' => $imageName,
            'user_id' => $user->id,
            // Keep this aligned with main Nano Visual Tools runs so gallery filters by tool_id
            'tool_id' => $tool->id,
            'prompt' => $finalPrompt,
            'model' => $imageModel->model_identifier,
            'resolution' => $aspectRatio,
            'conversation_id' => $conversation->conversation_id,
            'is_conversational' => true,
            'generation_data' => [
                'visual_tool_id' => $tool->id,
                'tool_name' => $tool->name,
                'tool_slug' => $tool->slug,
                'aspect_ratio' => $aspectRatio,
                'features' => $generationData['features'] ?? [],
                'provider' => 'Google Gemini',
                'regenerated_from' => $sourceImage->id,
                'regeneration_options' => [
                    'modification_prompt' => trim($request->input('modification_prompt', '')),
                    'layout_change' => $request->boolean('layout_change'),
                    'style_change' => $request->boolean('style_change'),
                    'color_change' => $request->boolean('color_change'),
                    'lighting_change' => $request->boolean('lighting_change'),
                    'detail_enhance' => $request->boolean('detail_enhance'),
                ],
            ],
        ]);
    }

    /**
     * Save a generated result as an example (Admin only)
     */
    public function saveExample(Request $request)
    {
        // Check if user is admin
        if (!Auth::check() || Auth::user()->role != 'admin') {
            return response()->json(['error' => 'Unauthorized. Admin access required.'], 403);
        }

        $request->validate([
            'visual_tool_id' => 'required|exists:visual_tools,id',
            'title' => 'required|string|max:255',
            'prompt' => 'nullable|string',
            'features' => 'nullable|array',
            'image_uploads' => 'nullable|array',
            'result_image_url' => 'required|string',
        ]);

        $tool = VisualTool::findOrFail($request->visual_tool_id);
        $user = Auth::user();
        $userName = Str::slug($user->name);
        $timestamp = now()->format('YmdHis');
        $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
        $containerName = config('filesystems.disks.azure.container');
        $azureBaseUrl = config('filesystems.disks.azure.url') . $containerName . '/';

        // Process image uploads - convert data URLs to Azure URLs if needed
        $processedImageUploads = [];
        if ($request->image_uploads && is_array($request->image_uploads)) {
            foreach ($request->image_uploads as $uploadName => $imageData) {
                // Check if it's a data URL (base64)
                if (is_string($imageData) && strpos($imageData, 'data:image') === 0) {
                    try {
                        // Extract base64 data
                        list($type, $data) = explode(';', $imageData);
                        list(, $data) = explode(',', $data);
                        $imageBinary = base64_decode($data);
                        
                        // Get mime type
                        $mimeType = explode(':', $type)[1];
                        $extension = explode('/', $mimeType)[1];
                        
                        // Upload to Azure
                        $imageName = "example-images/{$tool->slug}-{$uploadName}-{$userName}-{$timestamp}.{$extension}";
                        $blobClient->createBlockBlob($containerName, $imageName, $imageBinary, new CreateBlockBlobOptions());
                        
                        // Store the Azure URL
                        $processedImageUploads[$uploadName] = $azureBaseUrl . $imageName;
                    } catch (\Exception $e) {
                        Log::error('Failed to upload reference image for example: ' . $e->getMessage());
                        // Fallback to original data URL if upload fails
                        $processedImageUploads[$uploadName] = $imageData;
                    }
                } else {
                    // Already a URL, keep as-is
                    $processedImageUploads[$uploadName] = $imageData;
                }
            }
        }

        $example = VisualToolExample::create([
            'visual_tool_id' => $request->visual_tool_id,
            'title' => $request->title,
            'prompt' => $request->prompt,
            'features' => $request->features,
            'image_uploads' => !empty($processedImageUploads) ? $processedImageUploads : null,
            'result_image_url' => $request->result_image_url,
            'is_active' => true,
            'sort_order' => 0,
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Example saved successfully!',
            'example' => $example,
        ]);
    }

    /**
     * Get all active examples for a specific tool
     */
    public function getExamples($toolId)
    {
        $examples = VisualToolExample::forTool($toolId)
            ->active()
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'examples' => $examples,
        ]);
    }

    /**
     * Load a specific example's data
     */
    public function loadExample($id)
    {
        $example = VisualToolExample::with('visualTool')->findOrFail($id);

        if (!$example->is_active) {
            return response()->json(['error' => 'This example is not available.'], 404);
        }

        return response()->json([
            'success' => true,
            'example' => $example,
        ]);
    }

    /**
     * Rephrase a prompt using AI
     */
    public function rephrase(Request $request)
    {
        $request->validate(['prompt' => 'required|string']);

        $prompt = $request->input('prompt');
        $rephrased = toolRephrasePrompt($prompt);

        return response()->json(['rephrased' => $rephrased]);
    }
}

