<?php

namespace App\Traits;

use App\Models\ImageGenerationError;
use Illuminate\Support\Facades\Log;

trait LogsImageGenerationErrors
{
    /**
     * Log an image generation error to the database
     *
     * @param string $errorType The type/category of error (e.g., 'API_ERROR', 'UPLOAD_FAILED', 'PROCESSING_ERROR')
     * @param string $errorMessage The error message
     * @param array $context Additional context (model, provider, prompt, etc.)
     * @return ImageGenerationError|null
     */
    protected function logImageGenerationError(
        string $errorType,
        string $errorMessage,
        array $context = []
    ): ?ImageGenerationError {
        try {
            $error = ImageGenerationError::create([
                'user_id' => auth()->id(),
                'model' => $context['model'] ?? null,
                'provider' => $context['provider'] ?? null,
                'error_type' => $errorType,
                'error_message' => $errorMessage,
                'prompt' => $context['prompt'] ?? null,
                'resolution' => $context['resolution'] ?? null,
                'style' => $context['style'] ?? null,
                'request_data' => $context['request_data'] ?? null,
                'response_data' => $context['response_data'] ?? null,
                'http_status_code' => $context['http_status_code'] ?? null,
                'endpoint' => $context['endpoint'] ?? null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'page_url' => request()->fullUrl(),
                'route_name' => request()->route()?->getName(),
            ]);

            // Also log to Laravel logs for backup
            Log::error('Image Generation Error', [
                'error_type' => $errorType,
                'error_message' => $errorMessage,
                'user_id' => auth()->id(),
                'context' => $context,
            ]);

            return $error;
        } catch (\Exception $e) {
            // If database logging fails, at least log to Laravel logs
            Log::error('Failed to log image generation error to database', [
                'exception' => $e->getMessage(),
                'error_type' => $errorType,
                'error_message' => $errorMessage,
            ]);

            return null;
        }
    }

    /**
     * Extract error type from exception or response
     *
     * @param \Exception|array $error
     * @return string
     */
    protected function extractErrorType($error): string
    {
        if ($error instanceof \Exception) {
            $className = class_basename($error);
            
            // Map common exception types to error types
            if (str_contains($className, 'HttpException') || str_contains($className, 'ClientException')) {
                return 'API_ERROR';
            }
            if (str_contains($className, 'ConnectionException') || str_contains($className, 'TimeoutException')) {
                return 'CONNECTION_ERROR';
            }
            if (str_contains($className, 'ValidationException')) {
                return 'VALIDATION_ERROR';
            }
            
            return 'GENERAL_ERROR';
        }

        if (is_array($error)) {
            if (isset($error['error']['type'])) {
                return strtoupper($error['error']['type']);
            }
            if (isset($error['error']['code'])) {
                return 'API_ERROR_' . $error['error']['code'];
            }
        }

        return 'UNKNOWN_ERROR';
    }

    /**
     * Extract error message from exception or response
     *
     * @param \Exception|array|string $error
     * @return string
     */
    protected function extractErrorMessage($error): string
    {
        if ($error instanceof \Exception) {
            return $error->getMessage();
        }

        if (is_array($error)) {
            if (isset($error['error']['message'])) {
                return $error['error']['message'];
            }
            if (isset($error['message'])) {
                return $error['message'];
            }
            return json_encode($error);
        }

        return (string) $error;
    }
}

