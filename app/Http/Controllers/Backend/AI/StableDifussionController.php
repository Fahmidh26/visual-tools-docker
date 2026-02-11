<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use App\Models\StableDiffusionGeneratedImage;
use App\Models\StableDiffusionImageLike;
use App\Models\GeneratedImage;
use App\Models\SiteSettings;
use App\Models\ImageModel;
use App\Models\NanoChatSession;
use App\Services\StableDiffusionService;
use App\Services\NanoBananaConversationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;
use App\Models\PromptLibrary;
use MicrosoftAzure\Storage\Blob\BlobRestProxy;
use MicrosoftAzure\Storage\Blob\Models\CreateBlockBlobOptions;

class StableDifussionController extends Controller
{
    protected $stableDiffusionService;
    protected $siteSettings;
    protected $conversationService;

    public function __construct(
        StableDiffusionService $stableDiffusionService,
        NanoBananaConversationService $conversationService
    ) {
        $this->stableDiffusionService = $stableDiffusionService;
        $this->siteSettings = SiteSettings::find(1);
        $this->conversationService = $conversationService;
    }

    public function index()
{
    $prompt_library = PromptLibrary::whereHas('category', function ($query) {
        $query->where('category_name', 'Image');
    })->orderby('id', 'asc')->limit(50)->get();

    $images = StableDiffusionGeneratedImage::where('user_id', auth()->id())->orderBy('id', 'desc')->get();

    // Append the full Azure URL to each image
    foreach ($images as $image) {
        $image->image_url = config('filesystems.disks.azure.url') 
            . config('filesystems.disks.azure.container') 
            . '/' . $image->image_url;
    }

    return view('backend.image_generate.stable_diffusion', compact('images', 'prompt_library'));
}

    public function generate(Request $request)
    {
        Log::info('Request Data:', $request->all());

        $request->validate([
            'prompt' => 'required|string',
            'hiddenStyle' => 'nullable|string',
            'imageFormat' => 'nullable|string',
            'modelVersion' => 'nullable|string',
        ]);

        $prompt = $request->input('prompt');
        $style = $request->input('hiddenStyle');
        $imageFormat = $request->input('imageFormat') ?? 'webp';
        $modelVersion = $request->input('modelVersion') ?? 'sd3.5-medium';
        $optimizePrompt = $request->input('hiddenPromptOptimize') ?? '0';
        $mode = $request->input('mode') ?? 'text-to-image';
        $baseImage = $request->file('base_image');
        $strength = $request->input('strength');

        // Set the appropriate endpoint
        $endpoints = [
            'sd-ultra' => env('STABLE_DIFFUSION_API_URL_ULTRA', 'https://api.stability.ai/v2beta/stable-image/generate/ultra'),
            'sd-core' => env('STABLE_DIFFUSION_API_URL_CORE', 'https://api.stability.ai/v2beta/stable-image/generate/core'),
            'default' => env('STABLE_DIFFUSION_API_URL', 'https://api.stability.ai/v2beta/stable-image/generate/sd3'),
        ];

        $endpoint = $endpoints['default'];
        if (array_key_exists($modelVersion, $endpoints)) {
            $endpoint = $endpoints[$modelVersion];
        }

        Log::info('Selected Model Version:', ['modelVersion' => $modelVersion]);
        Log::info('Resolved Endpoint:', ['endpoint' => $endpoint]);

        $rephrasedPrompt = $optimizePrompt == '1' ? rephrasePrompt($prompt) : $prompt;

        Log::info('before Requestsend to service');

        if (!hasEnoughCreditsForSD($modelVersion)) {
            return response()->json([
                'error' => 'Not enough credits to generate the image.',
            ], 402); // 402 Payment Required (semantically correct)
        }


        // Call the service to generate the image
        $result = $this->stableDiffusionService->generateImage(
            $endpoint,
            $rephrasedPrompt,
            $imageFormat,
            $modelVersion,
            $mode,
            $baseImage,
            $strength,
            $style
        );

        Log::info('After Request:', $result);

        if (isset($result['error'])) {
            $user = auth()->user();
            $errorMessage = ($user && $user->role === 'admin')
                ? $result['error']
                : 'An error occurred. Please try again later.';

            return response()->json([
                'error' => $errorMessage,
            ], $result['status'] ?? 400);
        }

        // ✅ Deduct credits only on success
        deductCreditsForSD($modelVersion);

        return response()->json([
            'image_url' => $result['image_url'] ?? null,
            'image_base64' => $result['image_base64'] ?? null,
            'prompt' => $rephrasedPrompt,
        ]);
    }



public function likeImage(Request $request)
{
    $imageId = $request->input('image_id');
    $user = auth()->user();

    $like = StableDiffusionImageLike::where('user_id', $user->id)->where('image_id', $imageId)->first();

    if ($like) {
        $like->delete(); // Unlike the image
        $status = 'unliked';
    } else {
        StableDiffusionImageLike::create([
            'user_id' => $user->id,
            'image_id' => $imageId
        ]);
        $status = 'liked';
    }

    $likesCount = StableDiffusionImageLike::where('image_id', $imageId)->count();

    return response()->json([
        'status' => $status,
        'likes_count' => $likesCount
    ]);
}

public function incrementDownloadCount($id)
{
    $image = StableDiffusionGeneratedImage::findOrFail($id);
    $image->increment('downloads');
    
    return response()->json(['status' => 'success']);
}


// STABLE VIDEO

public function Videoindex()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.video.stable_video',compact('apiKey'));
}


public function generateVideo(Request $request)
{
    $imagePath = $request->file('image')->getRealPath(); // Uploaded image
    $apiUrl = "https://api.stability.ai/v2beta/image-to-video";
    $configapiKey = config('services.stable_diffusion.api_key'); // API key from config

    // Send request to generate the video
    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
    ])->attach(
        'image', file_get_contents($imagePath), $request->file('image')->getClientOriginalName()
    )->post($apiUrl, [
        'seed' => $request->input('seed', 0),
        'cfg_scale' => $request->input('cfg_scale', 1.8),
        'motion_bucket_id' => $request->input('motion_bucket_id', 127),
    ]);

    // Check for successful response
    if ($response->successful()) {
        $generationId = $response->json()['id'];

        Log::info('Video Generation Successful', [
            'generation_id' => $generationId,
        ]);
        // Return the generation ID in the response
        return response()->json([
            'message' => 'Video generation started',
            'generation_id' => $generationId,
        ]);
    } else {

        Log::error('Video Generation Failed', [
            'error' => $response->json(),
            'status_code' => $response->status(),
        ]);
        return response()->json(['error' => $response->json()], $response->status());
    }
}


public function getVideoResult($generationId)
{
    $apiUrl = "https://api.stability.ai/v2beta/image-to-video/result/{$generationId}";
    $configapiKey = config('services.stable_diffusion.api_key'); // API key from config

    // Send GET request to fetch the video result
    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
        'Accept' => 'application/json',  // Accept JSON response
    ])->get($apiUrl);

    // Check if video generation is in-progress (status: 202)
    if ($response->status() == 202) {
        return response()->json([
            'message' => 'Video generation in progress, try again in a few seconds.',
            'status' => 202,
            'generation_id' => $generationId,  // Return the generation ID for polling
        ]);
    }

    // Check if video generation is complete (status: 200)
    if ($response->status() == 200) {
        $videoData = $response->json();
        
        // Base64-encoded video data
        $videoBase64 = $videoData['video'];

        // Decode base64 video and save to storage
        $videoPath = 'videos/video_' . time() . '.mp4';
        Storage::put($videoPath, base64_decode($videoBase64));  // Save decoded video to disk

        // Return the video URL
        return response()->json([
            'message' => 'Video generation complete!',
            'video_url' => asset('storage/' . $videoPath), // URL to access the video
        ]);
    }

    // Handle error response
    return response()->json([
        'error' => $response->json(),
        'status' => $response->status(),
    ]);
}


public function AiContentCreatorImageToVideo(Request $request)
{
    ini_set('max_execution_time', 300);

    $endpoints = [
        'sd-ultra' => env('STABLE_DIFFUSION_API_URL_ULTRA', 'https://api.stability.ai/v2beta/stable-image/generate/ultra'),
        'sd-core' => env('STABLE_DIFFUSION_API_URL_CORE', 'https://api.stability.ai/v2beta/stable-image/generate/core'),
        'default' => env('STABLE_DIFFUSION_API_URL', 'https://api.stability.ai/v2beta/stable-image/generate/sd3'),
    ];

    $endpoint = $endpoints['default'];

    // Image generation step - Mocked for simplicity.
    $image_url = $request->input('image_url'); // Should be validated as part of request
    if (!$image_url) {
        return response()->json(['error' => 'Image URL is required'], 400);
    }

    try {
        $fileName = basename($image_url);
        $filePath = storage_path('app/public/' . $fileName);

        // Download image if not already stored
        if (!file_exists($filePath)) {
            file_put_contents($filePath, file_get_contents($image_url));
        }

        $image = Image::make($filePath);
        $image->resize(768, 768);
        $resizedImagePath = storage_path('app/public/resized_image_' . time() . '.jpg');
        $image->save($resizedImagePath);

    } catch (\Exception $e) {
        Log::error('Image processing failed', ['error' => $e->getMessage()]);
        return response()->json(['error' => 'Image processing failed'], 500);
    }

    $apiUrl = "https://api.stability.ai/v2beta/image-to-video";
    $apiKey = config('services.stable_diffusion.api_key');

    $videoResponse = Http::withHeaders([
        'Authorization' => 'Bearer ' . $apiKey,
    ])->attach('image', fopen($resizedImagePath, 'r'), basename($resizedImagePath))->post($apiUrl, [
        'image_url' => $image_url,
        'seed' => $request->input('seed', 0),
        'cfg_scale' => $request->input('cfg_scale', 1.8),
        'motion_bucket_id' => $request->input('motion_bucket_id', 127),
    ]);

    if (!$videoResponse->successful()) {
        return response()->json(['error' => 'Video generation failed', 'details' => $videoResponse->json()], $videoResponse->status());
    }

    $generationId = $videoResponse->json()['id'];
    return response()->json([
        'message' => 'Video generation started',
        'generation_id' => $generationId,
    ]);
}


// TEXT TO VIDEO 
public function TextVideoindex()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.video.stable_text_video',compact('apiKey'));
}

public function generateImageToVideo(Request $request)
{

    ini_set('max_execution_time', 300);


     // Set the appropriate endpoint
     $endpoints = [
        'sd-ultra' => env('STABLE_DIFFUSION_API_URL_ULTRA', 'https://api.stability.ai/v2beta/stable-image/generate/ultra'),
        'sd-core' => env('STABLE_DIFFUSION_API_URL_CORE', 'https://api.stability.ai/v2beta/stable-image/generate/core'),
        'default' => env('STABLE_DIFFUSION_API_URL', 'https://api.stability.ai/v2beta/stable-image/generate/sd3'),
    ];

    $endpoint = $endpoints['default']; // Default to SD3 endpoint

    // Step 1: Validate the input
    Log::info('Step 1: Validation started.');
    $request->validate([
        'prompt' => 'required|string',
        'seed' => 'nullable|integer',
        'cfg_scale' => 'nullable|numeric',
        'motion_bucket_id' => 'nullable|integer',
    ]);
    Log::info('Step 1: Validation completed.');

    // Step 2: Generate Image
    Log::info('Step 2: Image generation started.');

    $prompt = $request->input('prompt');
    $style = $request->input('hiddenStyle', null);
    $imageFormat = 'jpeg'; // Default image format
    $modelVersion = 'sd3.5-large'; // Default model version

    if ($style) {
        $prompt .= " in " . $style;
    }

    Log::info('Prompt: ' . $prompt);

    //Call the service to generate the image
    $imageResult = $this->stableDiffusionService->generateImage($endpoint, $prompt, $imageFormat, $modelVersion);

    Log::info('Step 2: Image generation API response.', ['response' => $imageResult]);

    if (empty($imageResult['image_url'])) {
        Log::error('Step 2: Image generation failed. No image URL returned.');
        return response()->json(['error' => 'Image generation failed'], 500);
    }

    $imageUrl = $imageResult['image_url']; // Get the image URL
    Log::info('Step 2: Image generated successfully.', ['image_url' => $imageUrl]);

    try {
        // Step 2.1: Load the image from the local file path
        Log::info('Step 2.1: Loading the image from URL.', ['image_url' => $imageUrl]);
        $fileName = basename($imageUrl);

        // Build the local file path
        $filePath = storage_path('app/public/' . $fileName);
    
        // Check if the file exists
        if (!file_exists($filePath)) {
            Log::error('Step 2.1: File not found in storage.', ['file_path' => $filePath]);
            return response()->json(['error' => 'File not found in storage.'], 404);
        }
    
        // Load the image using Intervention
        $image = Image::make($filePath);
    
        Log::info('Step 2.1: Image loaded successfully.', ['file_path' => $filePath]);

    // Step 2.2: Resize the image to 768x768
    Log::info('Step 2.2: Resizing the image to 768x768.');
    $image->resize(768, 768);
    Log::info('Step 2.2: Image resized successfully.');

    // Step 3: Save the resized image locally
    $resizedImagePath = storage_path('app/public/resized_image_' . time() . '.jpg');
    Log::info('Step 3: Saving the resized image.', ['path' => $resizedImagePath]);
    $image->save($resizedImagePath);
    Log::info('Step 3: Resized image saved successfully.', ['path' => $resizedImagePath]);
    
    } catch (\Exception $e) {
        Log::error('Step 2.1: Image processing failed.', ['error' => $e->getMessage()]);
        return response()->json(['error' => 'Image processing failed'], 500);
    } 
   
    // Step 3: Use the Generated Image to Create a Video
    Log::info('Step 3: Video generation started.');

    $apiUrl = "https://api.stability.ai/v2beta/image-to-video";
    $configapiKey = config('services.stable_diffusion.api_key');

    Log::info('Sending video generation request to API.', ['api_url' => $apiUrl]);

    // Send the request to generate the video
    $videoResponse = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
    ])->attach('image', fopen($resizedImagePath, 'r'), basename($resizedImagePath))->post($apiUrl, [
        'image_url' => $imageUrl,
        'seed' => $request->input('seed', 0),
        'cfg_scale' => $request->input('cfg_scale', 1.8),
        'motion_bucket_id' => $request->input('motion_bucket_id', 127),
    ]);

    Log::info('Step 3: Video generation API response.', ['response' => $videoResponse->json()]);

    if (!$videoResponse->successful()) {
        Log::error('Step 3: Video generation failed.', ['details' => $videoResponse->json()]);
        return response()->json(['error' => 'Video generation failed', 'details' => $videoResponse->json()], $videoResponse->status());
    }

    $generationId = $videoResponse->json()['id'];
    Log::info('Step 3: Video generation successful.', ['generation_id' => $generationId]);

    // Step 4: Return the generation ID and image URL for polling
    Log::info('Step 4: Returning response with generation ID and image URL.');
    return response()->json([
        'message' => 'Video generation started',
        'image_url' => $imageUrl,
        'generation_id' => $generationId,
    ]);
}


// Upscale
public function UpscaleForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.video.stable_upscale',compact('apiKey'));
}

public function upscale(Request $request)
{
    Log::info('Upscale Request Data:', $request->all());

    $request->validate([
        'image' => 'required|image', // Validate that an image file is provided
        'prompt' => 'nullable|string', // Optional prompt
        'output_format' => 'nullable|string', // Output format
    ]);

    $image = $request->file('image');
    $prompt = $request->input('prompt') ?? '';
    $outputFormat = $request->input('output_format') ?? 'webp';
    $upscaleType = $request->input('upscale_type'); 
    $configapiKey = config('services.stable_diffusion.api_key');

    try {
        // Stability AI Upscale API endpoint
        $url = $upscaleType == 'fast' 
        ? "https://api.stability.ai/v2beta/stable-image/upscale/fast"
        : "https://api.stability.ai/v2beta/stable-image/upscale/conservative";

        // Prepare the image file
        $filePath = $image->getRealPath();

        $data = [
            'output_format' => $outputFormat,
        ];

        if ($upscaleType === 'conservative') {
            $data['prompt'] = $prompt;
        }

        // Make the HTTP request using Laravel's HTTP Client
        $response = Http::timeout(60) // Set timeout to 60 seconds
        ->withHeaders([
            'Authorization' => 'Bearer ' . $configapiKey,
            'accept' => 'image/*',
        ])->attach(
            'image', file_get_contents($filePath), $image->getClientOriginalName()
        )->asMultipart()->post($url, $data);

         // Log the response details
        Log::info('Received response from Stability AI Upscale API.', [
            'status_code' => $response->status(),
            'response_body' => $response->body(),
        ]);

        if ($response->successful()) {
            // Save the upscaled image
            $fileName = 'upscaled_' . $image->getClientOriginalName();
            $outputPath = 'images/upscaled/' . $fileName;
            Storage::disk('public')->put($outputPath, $response->body());

            return response()->json([
                'status' => 'success',
                'message' => 'Image upscaled successfully.',
                'upscaled_image_url' => asset('storage/' . $outputPath),
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => $response->json('error') ?? 'An error occurred while upscaling the image.',
            ], $response->status());
        }
    } catch (\Exception $e) {
        Log::error('Upscale Error: ' . $e->getMessage());
        return response()->json([
            'status' => 'error',
            'message' => 'An error occurred during the upscale process.',
        ], 500);
    }
}

// STABLE EDIT

public function EditForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.edit_form',compact('apiKey'));
}

public function editBackground(Request $request)
{
    
    // Log request data
    Log::info('Edit Background Request Data:', $request->all());

    // Validate input
    $request->validate([
        'subject_image' => 'required|file|mimes:jpeg,png,jpg',
        'background_prompt' => 'required|string',
        'output_format' => 'required|string|in:webp,jpeg,png',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'status' => 'error',
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    // Extract inputs
    $subjectImage = $request->file('subject_image');
    $backgroundPrompt = $request->input('background_prompt');
    $outputFormat = $request->input('output_format');
    $configapiKey = config('services.stable_diffusion.api_key');

    // API endpoint and key
    $url = "https://api.stability.ai/v2beta/stable-image/edit/replace-background-and-relight";

    try {
        // Prepare and log API request
        Log::info('Preparing to call Stability AI Replace Background API.', [
            'url' => $url,
            'background_prompt' => $backgroundPrompt,
            'output_format' => $outputFormat,
        ]);

        // Send API request
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configapiKey,
            'accept' => 'image/*',
        ])->attach(
            'subject_image',
            file_get_contents($subjectImage->getRealPath()),
            $subjectImage->getClientOriginalName()
        )->asMultipart()->post($url, [
            'background_prompt' => $backgroundPrompt,
            'output_format' => $outputFormat,
        ]);

        // Log response
        if ($response->successful()) {
            Log::info('Received successful response from Stability AI API.', [
                'status' => $response->status(),
                'id' => $response->json()['id'] ?? 'N/A',
            ]);

            // $imageUrl = "data:image/{$outputFormat};base64," . base64_encode($response->body());

            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Edit', 'Background edited using Stable Diffusion');

            // Return response
            return response()->json([
                'status' => 'success',
                'generation_id' =>  $response->json()['id'] ?? 'N/A',
            ]);
        } else {
            Log::error('Failed response from Stability AI API.', [
                'status' => $response->status(),
                'response_body' => $response->body(),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process the image.',
            ], 500);
        }
    } catch (\Exception $e) {
        // Log exception
        Log::error('Exception occurred during Stability AI Replace Background API call.', [
            'error_message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);

        return response()->json([
            'status' => 'error',
            'message' => 'An error occurred during the image processing.',
        ], 500);
    }
}

public function checkGenerationStatus(Request $request)
    {
        // Validate the request
        $request->validate([
            'generation_id' => 'required|string',
        ]);

        $generationId = $request->input('generation_id');
        $configapiKey = config('services.stable_diffusion.api_key');

        Log::info('inside check generation function 496' . $generationId);

        // Prepare the URL for the API request
        $url = "https://api.stability.ai/v2beta/results/{$generationId}";

        try {
            // Log the request to monitor progress
            Log::info('Checking generation status for generation ID: ' . $generationId);

            // Make the GET request to check the status of the generation
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $configapiKey,
                'Accept' => 'application/json' ,  // Or 'application/json' for base64 JSON
            ])->get($url);

    // Log the full response for debugging purposes
    Log::debug('Response status code', ['status_code' => $response->status()]);
    Log::debug('Response body', ['body' => $response->body()]);

    // Handle different status codes
    if ($response->status() === 202) {
        Log::info('Generation is still in progress', ['generation_id' => $generationId]);

        return response()->json([
            'status' => 'in-progress',
            'message' => 'Generation is still in progress.',
        ], 200);
    } elseif ($response->status() === 200) {
        $responseData = $response->json();

        // Safely extract keys
        $result = $responseData['result'] ?? null;
        $seed = $responseData['seed'] ?? null;

        if ($result && $seed) {
            Log::info('Generation completed successfully', ['seed' => $seed]);

            // Process and save to Azure
            $user = Auth::user();
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Decode base64 image
            $imageBinary = base64_decode($result);
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings && $this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode('webp', 80);
            $imageName = "generated-images/edit-background-{$userName}-{$timestamp}.webp";
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = 'Background replaced';
            $imageModel->model = 'stable-diffusion-edit-background';
            $imageModel->resolution = 'edit';
            $imageModel->save();

            return response()->json([
                'status' => 'success',
                'seed' => $seed,
                'image_url' => $azureBase . $imageName,
            ]);
        } else {
            Log::warning('Expected keys missing in completed generation response', ['response' => $responseData]);

            return response()->json([
                'status' => 'error',
                'message' => 'Generation completed, but result or seed is missing.',
            ], 500);
        }
    } else {
        // Handle unexpected status codes
        Log::error('Unexpected status code from API', [
            'status_code' => $response->status(),
            'body' => $response->body(),
        ]);

        return response()->json([
            'status' => 'error',
            'message' => 'Unexpected response from the server.',
        ], 500);
    }

         
        } catch (\Exception $e) {
            // Catch any exception that occurs during the request
            Log::error('Error occurred while checking generation status.', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while checking the generation status.',
            ], 500);
        }
    }


// Search and Recolor

public function searchAndRecolorForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.edit_without_async_form',compact('apiKey'));
}

public function searchAndRecolor(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    // Validate form inputs
    $request->validate([
        'subject_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        'prompt' => 'required|string',
        'select_prompt' => 'required|string',
        'output_format' => 'required|in:webp,png,jpg,jpeg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    try {
        // Extract inputs
        $file = $request->file('subject_image');
        $prompt = $request->input('prompt');
        $selectPrompt = $request->input('select_prompt');
        $outputFormat = $request->input('output_format');

        // Call Stability AI API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configapiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($file->getRealPath()),
            $file->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/edit/search-and-recolor',
            [
                'prompt' => $prompt,
                'select_prompt' => $selectPrompt,
                'output_format' => $outputFormat,
            ]
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Edit', 'Search and recolor completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/search-recolor-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt;
            $imageModel->model = 'stable-diffusion-search-recolor';
            $imageModel->resolution = 'edit';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        } else {
            // Log API failure
            Log::error('Search-and-Recolor API error', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $response->json()['message'] ?? 'An error occurred while processing the image.',
            ], $response->status());
        }
    } catch (\Exception $e) {
        // Log exception
        Log::error('Search-and-Recolor Exception', ['error' => $e->getMessage()]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}



// STABLE EDIT
public function RemoveBgForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.remove_bg_form',compact('apiKey'));
}

    public function editRemoveBackground(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    $request->validate([
        'subject_image' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
        'output_format' => 'required|in:webp,png,jpg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    try {
        $image = $request->file('subject_image');
        $outputFormat = $request->input('output_format');

        // Call Stability AI API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configapiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($image->getRealPath()),
            $image->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/edit/remove-background',
            [
                'output_format' => $outputFormat,
            ]
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Edit', 'Background removed using Stable Diffusion');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/remove-bg-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = 'Background removed';
            $imageModel->model = 'stable-diffusion-remove-bg';
            $imageModel->resolution = 'edit';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        } else {
            // Log error response from API
            Log::error('Remove background API error', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $response->json()['message'] ?? 'An error occurred while processing the image.',
            ], $response->status());
        }
    } catch (\Exception $e) {
        // Log exception
        Log::error('Remove background exception', ['error' => $e->getMessage()]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}


// Stable Search and Replace
public function SearchReplaceForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.search_and_replace_form',compact('apiKey'));
}

public function searchAndReplace(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    // Validate the form inputs
    $request->validate([
        'subject_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        'prompt' => 'required|string',
        'search_prompt' => 'required|string',
        'output_format' => 'required|in:webp,png,jpg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    try {
        // Get the uploaded file and inputs
        $file = $request->file('subject_image');
        $prompt = $request->input('prompt');
        $searchPrompt = $request->input('search_prompt');
        $outputFormat = $request->input('output_format');

        // Call Stability AI API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configapiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($file->getRealPath()),
            $file->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/edit/search-and-replace',
            [
                'prompt' => $prompt,
                'search_prompt' => $searchPrompt,
                'output_format' => $outputFormat,
            ]
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Edit', 'Search and replace completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/search-replace-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt;
            $imageModel->model = 'stable-diffusion-search-replace';
            $imageModel->resolution = 'edit';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        } else {
            // Log API failure
            Log::error('Search-and-Replace API error', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $response->json()['message'] ?? 'An error occurred while processing the image.',
            ], $response->status());
        }
    } catch (\Exception $e) {
        // Log exception
        Log::error('Search-and-Replace Exception', ['error' => $e->getMessage()]);

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

    // Stable Edit Erase

    public function eraseForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.erase_form',compact('apiKey'));
}

   public function erase(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    $request->validate([
        'image' => 'required|file|mimes:png,jpg,jpeg,webp',
        'mask' => 'required|file|mimes:png,jpg,jpeg,webp',
        'output_format' => 'required|in:webp,png,jpg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    $image = $request->file('image');
    $mask = $request->file('mask');
    $outputFormat = $request->input('output_format');

    // 3. Call Stability AI for erasing
    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
        'Accept' => 'image/*',
    ])->attach(
        'image',
        file_get_contents($image->getRealPath()),
        $image->getClientOriginalName()
    )->attach(
        'mask',
        file_get_contents($mask->getRealPath()),
        $mask->getClientOriginalName()
    )->post(
        'https://api.stability.ai/v2beta/stable-image/edit/erase',
        [
            'output_format' => $outputFormat,
        ]
    );

    if ($response->ok()) {
        // Deduct credits after successful API call
        deductUserTokensAndCredits(0, $requiredCredits);
        logActivity('Image Edit', 'Image erased using Stable Diffusion');

        // Process and save to Azure
        $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
        $userName = Str::slug($user->name);
        $timestamp = now()->format('YmdHis');
        $container = config('filesystems.disks.azure.container');
        $azureBase = config('filesystems.disks.azure.url') . $container . '/';

        // Process output image with watermark
        $imageBinary = $response->body();
        $sourceImage = Image::make($imageBinary);
        
        // Add watermark if available
        if ($this->siteSettings->watermark) {
            $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
            $watermark = Image::make($watermarkPath);
            $sourceImage->insert($watermark, 'bottom-right', 10, 10);
        }
        
        $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
        $imageName = "generated-images/erase-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
        
        $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
        
        // Save to database
        $imageModel = new GeneratedImage();
        $imageModel->image = $imageName;
        $imageModel->user_id = $user->id;
        $imageModel->prompt = 'Image erase/edit';
        $imageModel->model = 'stable-diffusion-edit';
        $imageModel->resolution = 'edit';
        $imageModel->save();

        return response()->json([
            'success' => true,
            'image_url' => $azureBase . $imageName,
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => $response->json(),
    ], $response->status());
}


// Edit Inpaint
public function inpaintForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.inpaint_form',compact('apiKey'));
}

public function inpaint(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    $request->validate([
        'image' => 'required|file|mimes:png,jpg,jpeg,webp',
        'mask' => 'nullable|file|mimes:png,jpg,jpeg,webp',
        'prompt' => 'required|string',
        'output_format' => 'required|in:webp,png,jpg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    log::info('Inpaint Request Data:', $request->all());

    $image = $request->file('image');
    $mask = $request->file('mask');
    $prompt = $request->input('prompt');
    $outputFormat = $request->input('output_format');

    // Call Stability API
    $http = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
        'Accept' => 'image/*',
    ])->attach(
        'image',
        file_get_contents($image->getRealPath()),
        $image->getClientOriginalName()
    );

    if ($mask) {
        $http->attach(
            'mask',
            file_get_contents($mask->getRealPath()),
            $mask->getClientOriginalName()
        );
    }

    $response = $http->post(
        'https://api.stability.ai/v2beta/stable-image/edit/inpaint',
        [
            'prompt' => $prompt,
            'output_format' => $outputFormat,
        ]
    );

    if ($response->ok()) {
        // Deduct credits after successful API call
        deductUserTokensAndCredits(0, $requiredCredits);
        logActivity('Image Edit', 'Image inpainted using Stable Diffusion');

        // Process and save to Azure
        $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
        $userName = Str::slug($user->name);
        $timestamp = now()->format('YmdHis');
        $container = config('filesystems.disks.azure.container');
        $azureBase = config('filesystems.disks.azure.url') . $container . '/';

        // Process output image with watermark
        $imageBinary = $response->body();
        $sourceImage = Image::make($imageBinary);
        
        // Add watermark if available
        if ($this->siteSettings->watermark) {
            $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
            $watermark = Image::make($watermarkPath);
            $sourceImage->insert($watermark, 'bottom-right', 10, 10);
        }
        
        $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
        $imageName = "generated-images/inpaint-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
        
        $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
        
        // Save to database
        $imageModel = new GeneratedImage();
        $imageModel->image = $imageName;
        $imageModel->user_id = $user->id;
        $imageModel->prompt = $prompt;
        $imageModel->model = 'stable-diffusion-inpaint';
        $imageModel->resolution = 'edit';
        $imageModel->save();

        return response()->json([
            'success' => true,
            'image_url' => $azureBase . $imageName,
        ]);
    }

    return response()->json([
        'success' => false,
        'message' => $response->json(),
    ], $response->status());
}

// Edit Outpaint
public function outpaintForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.outpaint_form',compact('apiKey'));
}

public function stablecanvasForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_edit.new-stable',compact('apiKey'));
}


public function outpaint(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    $request->validate([
        'image' => 'required|file|mimes:png,jpg,jpeg,webp',
        'output_format' => 'required|in:webp,png,jpg',
    ]);

    // Check and deduct credits (5 credits for edit)
    $user = Auth::user();
    $requiredCredits = 5;
    if ($user->credits_left < $requiredCredits) {
        return response()->json([
            'success' => false,
            'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
        ], 403);
    }

    log::info('Outpaint Request Data:', $request->all());

    $left = intval($request->input('left', 0));
    $right = intval($request->input('right', 0));
    $up = intval($request->input('up', 0));
    $down = intval($request->input('down', 0));

    if ($left === 0 && $right === 0 && $up === 0 && $down === 0) {
        return response()->json([
            'success' => false,
            'message' => 'At least one of the inputs (left, right, up, or down) is required.',
        ], 422);
    }

    $image = $request->file('image');
    $outputFormat = $request->input('output_format');

    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
        'Accept' => 'image/*',
    ])->timeout(90)
    ->attach(
        'image',
        file_get_contents($image->getRealPath()),
        $image->getClientOriginalName()
    )->post(
        'https://api.stability.ai/v2beta/stable-image/edit/outpaint',
        [
            'left' => $left,
            'right' => $right,
            'up' => $up,
            'down' => $down,
            'output_format' => $outputFormat,
        ]
    );

    if ($response->ok()) {
        // Deduct credits after successful API call
        deductUserTokensAndCredits(0, $requiredCredits);
        logActivity('Image Edit', 'Image outpainted using Stable Diffusion');

        // Process and save to Azure
        $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
        $userName = Str::slug($user->name);
        $timestamp = now()->format('YmdHis');
        $container = config('filesystems.disks.azure.container');
        $azureBase = config('filesystems.disks.azure.url') . $container . '/';

        // Process output image with watermark
        $imageBinary = $response->body();
        $sourceImage = Image::make($imageBinary);
        
        // Add watermark if available
        if ($this->siteSettings->watermark) {
            $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
            $watermark = Image::make($watermarkPath);
            $sourceImage->insert($watermark, 'bottom-right', 10, 10);
        }
        
        $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
        $imageName = "generated-images/outpaint-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
        
        $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
        
        // Save to database
        $imageModel = new GeneratedImage();
        $imageModel->image = $imageName;
        $imageModel->user_id = $user->id;
        $imageModel->prompt = 'Image outpaint/edit';
        $imageModel->model = 'stable-diffusion-outpaint';
        $imageModel->resolution = 'edit';
        $imageModel->save();

        return response()->json([
            'success' => true,
            'image_url' => $azureBase . $imageName,
        ]);
    } else {
        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }
}

// CONTROL START FINAL
/**
     * Sketch Control - Converts sketches to refined images
     */
    public function sketch(Request $request)
    {
        $configApiKey = config('services.stable_diffusion.api_key');

        $request->validate([
            'image' => 'required|file|mimes:png,jpg,jpeg,webp',
            'prompt' => 'required|string|max:10000',
            'control_strength' => 'nullable|numeric|min:0|max:1',
            'negative_prompt' => 'nullable|string|max:10000',
            'seed' => 'nullable|integer|min:0|max:4294967294',
            'output_format' => 'required|in:webp,png,jpeg',
            'style_preset' => 'nullable|string',
        ]);

        // Check and deduct credits (5 credits for control)
        $user = Auth::user();
        $requiredCredits = 5;
        if ($user->credits_left < $requiredCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
            ], 403);
        }

        Log::info('Sketch Control Request Data:', $request->all());

        $image = $request->file('image');
        $prompt = $request->input('prompt');
        $controlStrength = $request->input('control_strength', 0.7);
        $negativePrompt = $request->input('negative_prompt');
        $seed = $request->input('seed', 0);
        $outputFormat = $request->input('output_format');
        $stylePreset = $request->input('style_preset');

        // Prepare API request
        $data = [
            'prompt' => $prompt,
            'control_strength' => $controlStrength,
            'output_format' => $outputFormat,
            'seed' => $seed,
        ];

        if ($negativePrompt) {
            $data['negative_prompt'] = $negativePrompt;
        }

        if ($stylePreset) {
            $data['style_preset'] = $stylePreset;
        }

        // Call Stability API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configApiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($image->getRealPath()),
            $image->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/control/sketch',
            $data
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Control', 'Sketch control completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/control-sketch-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt;
            $imageModel->model = 'stable-diffusion-control-sketch';
            $imageModel->resolution = 'control';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }

    /**
     * Structure Control - Maintains structure while transforming image
     */
    public function structure(Request $request)
    {
        $configApiKey = config('services.stable_diffusion.api_key');

        $request->validate([
            'image' => 'required|file|mimes:png,jpg,jpeg,webp',
            'prompt' => 'required|string|max:10000',
            'control_strength' => 'nullable|numeric|min:0|max:1',
            'negative_prompt' => 'nullable|string|max:10000',
            'seed' => 'nullable|integer|min:0|max:4294967294',
            'output_format' => 'required|in:webp,png,jpeg',
            'style_preset' => 'nullable|string',
        ]);

        // Check and deduct credits (5 credits for control)
        $user = Auth::user();
        $requiredCredits = 5;
        if ($user->credits_left < $requiredCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
            ], 403);
        }

        Log::info('Structure Control Request Data:', $request->all());

        $image = $request->file('image');
        $prompt = $request->input('prompt');
        $controlStrength = $request->input('control_strength', 0.7);
        $negativePrompt = $request->input('negative_prompt');
        $seed = $request->input('seed', 0);
        $outputFormat = $request->input('output_format');
        $stylePreset = $request->input('style_preset');

        // Prepare API request
        $data = [
            'prompt' => $prompt,
            'control_strength' => $controlStrength,
            'output_format' => $outputFormat,
            'seed' => $seed,
        ];

        if ($negativePrompt) {
            $data['negative_prompt'] = $negativePrompt;
        }

        if ($stylePreset) {
            $data['style_preset'] = $stylePreset;
        }

        // Call Stability API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configApiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($image->getRealPath()),
            $image->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/control/structure',
            $data
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Control', 'Structure control completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/control-structure-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt;
            $imageModel->model = 'stable-diffusion-control-structure';
            $imageModel->resolution = 'control';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }

    /**
     * Style Guide Control - Generates image in the style of input image
     */
    public function styleGuide(Request $request)
    {
        $configApiKey = config('services.stable_diffusion.api_key');

        $request->validate([
            'image' => 'required|file|mimes:png,jpg,jpeg,webp',
            'prompt' => 'required|string|max:10000',
            'negative_prompt' => 'nullable|string|max:10000',
            'aspect_ratio' => 'nullable|in:16:9,1:1,21:9,2:3,3:2,4:5,5:4,9:16,9:21',
            'fidelity' => 'nullable|numeric|min:0|max:1',
            'seed' => 'nullable|integer|min:0|max:4294967294',
            'output_format' => 'required|in:webp,png,jpeg',
            'style_preset' => 'nullable|string',
        ]);

        // Check and deduct credits (5 credits for control)
        $user = Auth::user();
        $requiredCredits = 5;
        if ($user->credits_left < $requiredCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
            ], 403);
        }

        Log::info('Style Guide Control Request Data:', $request->all());

        $image = $request->file('image');
        $prompt = $request->input('prompt');
        $negativePrompt = $request->input('negative_prompt');
        $aspectRatio = $request->input('aspect_ratio', '1:1');
        $fidelity = $request->input('fidelity', 0.5);
        $seed = $request->input('seed', 0);
        $outputFormat = $request->input('output_format');
        $stylePreset = $request->input('style_preset');

        // Prepare API request
        $data = [
            'prompt' => $prompt,
            'aspect_ratio' => $aspectRatio,
            'fidelity' => $fidelity,
            'output_format' => $outputFormat,
            'seed' => $seed,
        ];

        if ($negativePrompt) {
            $data['negative_prompt'] = $negativePrompt;
        }

        if ($stylePreset) {
            $data['style_preset'] = $stylePreset;
        }

        // Call Stability API
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configApiKey,
            'Accept' => 'image/*',
        ])->attach(
            'image',
            file_get_contents($image->getRealPath()),
            $image->getClientOriginalName()
        )->post(
            'https://api.stability.ai/v2beta/stable-image/control/style',
            $data
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Control', 'Style guide control completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/control-style-guide-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt;
            $imageModel->model = 'stable-diffusion-control-style-guide';
            $imageModel->resolution = 'control';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }

    /**
     * Style Transfer Control - Transfers style from one image to another
     */
    public function styleTransfer(Request $request)
    {
        $configApiKey = config('services.stable_diffusion.api_key');

        $request->validate([
            'init_image' => 'required|file|mimes:png,jpg,jpeg,webp',
            'style_image' => 'required|file|mimes:png,jpg,jpeg,webp',
            'prompt' => 'nullable|string|max:10000',
            'negative_prompt' => 'nullable|string|max:10000',
            'seed' => 'nullable|integer|min:0|max:4294967294',
            'style_strength' => 'nullable|numeric|min:0|max:1',
            'composition_fidelity' => 'nullable|numeric|min:0|max:1',
            'change_strength' => 'nullable|numeric|min:0.1|max:1',
            'output_format' => 'required|in:webp,png,jpeg',
        ]);

        // Check and deduct credits (8 credits for style transfer)
        $user = Auth::user();
        $requiredCredits = 8;
        if ($user->credits_left < $requiredCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
            ], 403);
        }

        Log::info('Style Transfer Control Request Data:', $request->all());

        $initImage = $request->file('init_image');
        $styleImage = $request->file('style_image');
        $prompt = $request->input('prompt');
        $negativePrompt = $request->input('negative_prompt');
        $seed = $request->input('seed', 0);
        $styleStrength = $request->input('style_strength', 1);
        $compositionFidelity = $request->input('composition_fidelity', 0.9);
        $changeStrength = $request->input('change_strength', 0.9);
        $outputFormat = $request->input('output_format');

        // Prepare API request
        $data = [
            'output_format' => $outputFormat,
            'seed' => $seed,
            'style_strength' => $styleStrength,
            'composition_fidelity' => $compositionFidelity,
            'change_strength' => $changeStrength,
        ];

        if ($prompt) {
            $data['prompt'] = $prompt;
        }

        if ($negativePrompt) {
            $data['negative_prompt'] = $negativePrompt;
        }

        // Call Stability API with both images
        $http = Http::withHeaders([
            'Authorization' => 'Bearer ' . $configApiKey,
            'Accept' => 'image/*',
        ])->attach(
            'init_image',
            file_get_contents($initImage->getRealPath()),
            $initImage->getClientOriginalName()
        )->attach(
            'style_image',
            file_get_contents($styleImage->getRealPath()),
            $styleImage->getClientOriginalName()
        );

        $response = $http->post(
            'https://api.stability.ai/v2beta/stable-image/control/style-transfer',
            $data
        );

        if ($response->ok()) {
            // Deduct credits after successful API call
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Control', 'Style transfer completed');

            // Process and save to Azure
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            $container = config('filesystems.disks.azure.container');
            $azureBase = config('filesystems.disks.azure.url') . $container . '/';

            // Process output image with watermark
            $imageBinary = $response->body();
            $sourceImage = Image::make($imageBinary);
            
            // Add watermark if available
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $container . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode($outputFormat === 'jpg' ? 'jpeg' : $outputFormat, 80);
            $imageName = "generated-images/control-style-transfer-{$userName}-{$timestamp}." . ($outputFormat === 'jpg' ? 'jpeg' : $outputFormat);
            
            $blobClient->createBlockBlob($container, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $imageModel = new GeneratedImage();
            $imageModel->image = $imageName;
            $imageModel->user_id = $user->id;
            $imageModel->prompt = $prompt ?? 'Style transfer';
            $imageModel->model = 'stable-diffusion-control-style-transfer';
            $imageModel->resolution = 'control';
            $imageModel->save();

            return response()->json([
                'success' => true,
                'image_url' => $azureBase . $imageName,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }
// CONTROL START END


// SD Control (Sketch)
public function controlSketchForm()
{
    $apiKey = config('services.stable_diffusion.api_key');
    return view('backend.stable_control.sketch_form',compact('apiKey'));
}

public function controlSketch(Request $request)
{
    $configapiKey = config('services.stable_diffusion.api_key');

    $request->validate([
        'image' => 'required|file|mimes:png,jpg,jpeg',
        'prompt' => 'required|string',
        // 'control_strength' => 'required|numeric|min:0|max:1',
        'output_format' => 'required|in:webp,png,jpg',
        'control_type' => 'required|in:sketch,structure,style',
    ]);

    $image = $request->file('image');
    $prompt = $request->input('prompt');
    // $controlStrength = $request->input('control_strength');
    $outputFormat = $request->input('output_format');
    $controlType = $request->input('control_type');

    // Dynamically select the endpoint
    $endpoints = [
        'sketch' => 'https://api.stability.ai/v2beta/stable-image/control/sketch',
        'structure' => 'https://api.stability.ai/v2beta/stable-image/control/structure',
        'style' => 'https://api.stability.ai/v2beta/stable-image/control/style',
    ];

    $apiEndpoint = $endpoints[$controlType] ?? null;

     // Log the selected control type and endpoint
     Log::info('Control type selected:', ['control_type' => $controlType]);
     Log::info('API Endpoint being used:', ['endpoint' => $apiEndpoint]);

    if (!$apiEndpoint) {
        return response()->json(['success' => false, 'message' => 'Invalid control type'], 400);
    }

     // Log the request payload before calling the API
     Log::info('API Request Payload:', [
        'prompt' => $prompt,
        // 'control_strength' => $controlStrength,
        'output_format' => $outputFormat,
        'image_name' => $image->getClientOriginalName()
    ]);

    $response = Http::withHeaders([
        'Authorization' => 'Bearer ' . $configapiKey,
        'Accept' => 'image/*',
    ])->attach(
        'image',
        file_get_contents($image->getRealPath()),
        $image->getClientOriginalName()
    )->post($apiEndpoint, [
        'prompt' => $prompt,
        // 'control_strength' => $controlStrength,
        'output_format' => $outputFormat,
    ]);

     // Log the response status and data
     Log::info('API Response Status:', ['status' => $response->status()]);
     Log::debug('API Response Body:', ['body' => $response->body()]);

    if ($response->ok()) {
        return response($response->body(), 200)
            ->header('Content-Type', 'image/' . $outputFormat)
            ->header('Content-Disposition', 'inline');
    } else {
        Log::error('API Request Failed:', ['response' => $response->json()]);
        return response()->json([
            'success' => false,
            'message' => $response->json(),
        ], $response->status());
    }
}

    /**
     * Edit image using Nano Banana (Gemini conversational image editing)
     */
    public function nanoBananaEdit(Request $request)
    {
        // ⚠️ TESTING MODE - Set to true to use dummy images without consuming credits
        $testingMode = env('NANO_TESTING_MODE', true);

        $apiKey = env('GEMINI_API_KEY');
        if (!$apiKey && !$testingMode) {
            return response()->json([
                'success' => false,
                'message' => 'Gemini API key not configured'
            ], 500);
        }

        $request->validate([
            'canvas_image' => 'required|image|mimes:png,jpg,jpeg,webp|max:10240',
            'prompt' => 'required|string|max:5000',
            'conversation_id' => 'nullable|string',
        ]);

        $user = Auth::user();
        $requiredCredits = $testingMode ? 0 : 5;

        if ($user->credits_left < $requiredCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits. Required: ' . $requiredCredits . ', You have: ' . $user->credits_left,
            ], 403);
        }

        // 🧪 TESTING MODE: Return dummy images for testing UI/navigation
        if ($testingMode) {
            // Array of placeholder images from various free sources
            $dummyImages = [
                'https://picsum.photos/seed/' . rand(1, 1000) . '/800/800',
                'https://picsum.photos/seed/' . rand(1001, 2000) . '/800/800',
                'https://picsum.photos/seed/' . rand(2001, 3000) . '/800/800',
                'https://picsum.photos/seed/' . rand(3001, 4000) . '/800/800',
                'https://picsum.photos/seed/' . rand(4001, 5000) . '/800/800',
            ];

            // Pick a random dummy image
            $imageUrl = $dummyImages[array_rand($dummyImages)];

            // Generate a fake conversation ID
            $conversationId = $request->input('conversation_id') ?? 'test_conv_' . uniqid();

            // Simulate processing delay (optional)
            sleep(2);

            return response()->json([
                'success' => true,
                'image_url' => $imageUrl,
                'text_response' => "🧪 Testing Mode: This is a dummy response for prompt: \"{$request->input('prompt')}\". No credits were consumed and no actual AI processing occurred.",
                'conversation_id' => $conversationId,
            ]);
        }

        try {
            // Get or create Nano Banana model (use gemini-2.5-flash-image as default)
            $model = ImageModel::where('model_identifier', 'gemini-2.5-flash-image')->first();

            if (!$model) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nano Banana model not found'
                ], 500);
            }

            // Get or create conversation
            $conversationIdInput = $request->input('conversation_id');
            $conversation = $this->conversationService->getOrCreateConversation($conversationIdInput, $model);

            // Build API history
            $contents = $this->conversationService->buildApiHistory($conversation);

            // Process canvas image as reference image
            $imageFile = $request->file('canvas_image');
            $imageData = base64_encode(file_get_contents($imageFile->getRealPath()));
            $mimeType = $imageFile->getMimeType();

            // Add user prompt with reference image
            $userParts = [
                ['text' => $request->input('prompt')],
                [
                    'inlineData' => [
                        'mimeType' => $mimeType,
                        'data' => $imageData
                    ]
                ]
            ];

            $contents[] = ['role' => 'user', 'parts' => $userParts];

            // Build generation config
            $generationConfig = [
                'responseModalities' => ['TEXT', 'IMAGE'],
                'imageConfig' => [
                    'aspectRatio' => '1:1'
                ]
            ];

            $requestBody = [
                'contents' => $contents,
                'generationConfig' => $generationConfig
            ];

            // Add safety settings
            $requestBody['safetySettings'] = [
                [
                    'category' => 'HARM_CATEGORY_HARASSMENT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ],
                [
                    'category' => 'HARM_CATEGORY_HATE_SPEECH',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ],
                [
                    'category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ],
                [
                    'category' => 'HARM_CATEGORY_DANGEROUS_CONTENT',
                    'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'
                ]
            ];

            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model->model_identifier}:generateContent";

            // Make API call
            $response = Http::timeout(120)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post($endpoint, $requestBody);

            if (!$response->successful()) {
                Log::error('Nano Banana API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'API request failed: ' . $response->body()
                ], 500);
            }

            // Process response
            $responseData = $response->json();
            $candidates = $responseData['candidates'] ?? [];

            if (empty($candidates)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No response from AI'
                ], 500);
            }

            $candidate = $candidates[0];
            $parts = $candidate['content']['parts'] ?? [];

            // Extract image and text response
            $mainImageBase64 = null;
            $textResponse = null;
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

            if (!empty($textParts)) {
                $textResponse = implode("\n\n", $textParts);
            }

            if (!$mainImageBase64) {
                return response()->json([
                    'success' => false,
                    'message' => 'No image generated'
                ], 500);
            }

            // Decode and save image
            $imageBinary = base64_decode($mainImageBase64);
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $containerName = config('filesystems.disks.azure.container');
            $userName = Str::slug($user->name);
            $timestamp = now()->format('YmdHis');
            
            // Process image with watermark if available
            $sourceImage = Image::make($imageBinary);
            
            if ($this->siteSettings->watermark) {
                $watermarkPath = config('filesystems.disks.azure.url') . $containerName . '/' . $this->siteSettings->watermark;
                $watermark = Image::make($watermarkPath);
                $sourceImage->insert($watermark, 'bottom-right', 10, 10);
            }
            
            $compressedImage = $sourceImage->encode('png', 90);
            $imageName = "generated-images/nano-edit-{$userName}-{$timestamp}.png";
            
            $blobClient->createBlockBlob($containerName, $imageName, $compressedImage->__toString(), new CreateBlockBlobOptions());
            
            // Save to database
            $generatedImage = GeneratedImage::create([
                'image' => $imageName,
                'user_id' => $user->id,
                'prompt' => $request->input('prompt'),
                'model' => $model->name,
                'resolution' => 'edit',
            ]);

            // Save conversation turn
            $this->conversationService->saveTurn(
                $conversation,
                $request->input('prompt'),
                $parts,
                $mainImageBase64,
                $generatedImage,
                $requiredCredits,
                [], // request parameters
                1, // reference image count
                $textResponse,
                null // grounding sources
            );

            // Deduct credits
            deductUserTokensAndCredits(0, $requiredCredits);
            logActivity('Image Edit', 'Image edited using Nano Banana');

            $baseUrl = rtrim(config('filesystems.disks.azure.url'), '/');
            $imageUrl = "{$baseUrl}/{$containerName}/{$imageName}";

            return response()->json([
                'success' => true,
                'image_url' => $imageUrl,
                'text_response' => $textResponse,
                'conversation_id' => $conversation->conversation_id,
            ]);

        } catch (\Exception $e) {
            Log::error('Nano Banana edit error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all chat sessions for the authenticated user
     */
    public function getChatSessions(Request $request)
    {
        try {
            $user = Auth::user();

            $sessions = NanoChatSession::where('user_id', $user->id)
                ->orderBy('last_updated_at', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();

            return response()->json([
                'success' => true,
                'sessions' => $sessions
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching chat sessions', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch chat sessions'
            ], 500);
        }
    }

    /**
     * Save or update a chat session
     */
    public function saveChatSession(Request $request)
    {
        $request->validate([
            'session_id' => 'required|string',
            'conversation_id' => 'nullable|string',
            'messages' => 'required|array',
            'results' => 'nullable|array',
        ]);

        try {
            $user = Auth::user();

            $session = NanoChatSession::updateOrCreate(
                [
                    'session_id' => $request->session_id,
                    'user_id' => $user->id
                ],
                [
                    'conversation_id' => $request->conversation_id,
                    'messages' => $request->messages,
                    'results' => $request->results ?? [],
                    'last_updated_at' => now(),
                ]
            );

            return response()->json([
                'success' => true,
                'session' => $session
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving chat session', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to save chat session'
            ], 500);
        }
    }

    /**
     * Get a specific chat session
     */
    public function getChatSession(Request $request, $sessionId)
    {
        try {
            $user = Auth::user();

            $session = NanoChatSession::where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->first();

            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'session' => $session
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching chat session', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch chat session'
            ], 500);
        }
    }

    /**
     * Delete a chat session
     */
    public function deleteChatSession(Request $request, $sessionId)
    {
        try {
            $user = Auth::user();

            $session = NanoChatSession::where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->first();

            if (!$session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session not found'
                ], 404);
            }

            $session->delete();

            return response()->json([
                'success' => true,
                'message' => 'Session deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting chat session', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete chat session'
            ], 500);
        }
    }

}
