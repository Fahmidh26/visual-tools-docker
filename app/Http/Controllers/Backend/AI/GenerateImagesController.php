<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use App\Models\DalleImageGenerate as ModelsDalleImageGenerate;
use App\Models\FavoriteImageDalle;
use App\Models\LikedImagesDalle;
use App\Models\PackageHistory;
use App\Models\PromptLibrary;
use App\Models\PromptLibraryCategory;
use App\Models\PromptLibrarySubCategory;
use App\Models\SiteSettings;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use MicrosoftAzure\Storage\Blob\BlobRestProxy;
use MicrosoftAzure\Storage\Blob\Models\CreateBlockBlobOptions;
use Illuminate\Pagination\LengthAwarePaginator;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use OpenAI\Client as OpenAIClient;
use OpenAI\Laravel\Facades\OpenAI;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;
use App\Exports\GeneratedImagesExport;
use App\Models\Favorite;
use App\Models\GeneratedImage;
use Maatwebsite\Excel\Facades\Excel;

class GenerateImagesController extends Controller
{
    protected $siteSettings;

    public function __construct()
    {
        $this->siteSettings = SiteSettings::find(1);
    }

    // ========================================
    // Old image generator methods removed
    // Moved to NewImageGenerationController
    // ========================================
    // Removed methods:
    // - AIGenerateImageView() - Old DALL-E UI
    // - generateImage() - Old DALL-E 2/3 generation
    // - ExtractImage() - Extract prompt from image
    // - pocSwitchCase() - POC switch case UI
    // - ExtractAndGenerateSD() - Extract & generate with SD
    // - callOpenAIImageAPI() - Private helper
    // - toggleLike() - Duplicate (exists in NewImageGenerationController)
    // - toggleFavorite() - Duplicate (exists in NewImageGenerationController)
    // ========================================

    // Admin Manage Dalle Image
    public function DalleImageManageAdmin(Request $request)
    {
        // Start with optimized base query - only select needed columns
        $query = GeneratedImage::select([
            'id',
            'image',
            'prompt',
            'model',
            'resolution',
            'style',
            'in_frontend',
            'user_id',
            'created_at'
        ])->with(['user:id,name']); // Eager load only needed user columns

        // Apply filters
        $status = $request->get('status');
        if ($status && $status !== 'all') {
            $query->where('in_frontend', $status);
        }

        $model = $request->get('model');
        if ($model) {
            $query->where('model', $model);
        }

        $resolution = $request->get('resolution');
        if ($resolution) {
            $query->where('resolution', $resolution);
        }

        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        // Apply search filter if search term exists
        $search = $request->get('search');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('prompt', 'LIKE', '%' . $search . '%')
                    ->orWhere('in_frontend', 'LIKE', '%' . $search . '%')
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'LIKE', '%' . $search . '%')
                            ->orWhere('id', 'LIKE', '%' . $search . '%');
                    });
            });
        }

        // Apply sorting
        $sortBy = $request->get('sort_by', 'id');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Apply pagination - use simplePaginate for better performance on large datasets
        $perPage = $request->get('perPage', 25);
        $generatedImages = $query->paginate($perPage);

        // Cache the Azure base URL to avoid repeated config calls
        $azureBaseUrl = config('filesystems.disks.azure.url') . config('filesystems.disks.azure.container') . '/';

        // Add image URLs efficiently
        $generatedImages->getCollection()->transform(function ($image) use ($azureBaseUrl) {
            $image->image_url = $azureBaseUrl . $image->image;
            return $image;
        });

        $images = $generatedImages;
        $total = $images->total();

        // Calculate statistics with caching (cache for 5 minutes)
        $stats = \Illuminate\Support\Facades\Cache::remember('image_stats', 300, function () {
            return [
                'total' => GeneratedImage::count(),
                'active' => GeneratedImage::where('in_frontend', 'active')->count(),
                'inactive' => GeneratedImage::where('in_frontend', 'inactive')->count(),
                'by_model' => GeneratedImage::select('model', DB::raw('count(*) as count'))
                    ->groupBy('model')
                    ->pluck('count', 'model')
                    ->toArray(),
                'by_resolution' => GeneratedImage::select('resolution', DB::raw('count(*) as count'))
                    ->groupBy('resolution')
                    ->pluck('count', 'resolution')
                    ->toArray(),
                'today' => GeneratedImage::whereDate('created_at', today())->count(),
                'this_week' => GeneratedImage::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                'this_month' => GeneratedImage::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            ];
        });

        // Get unique models and resolutions for filters with caching
        $models = \Illuminate\Support\Facades\Cache::remember('image_models', 600, function () {
            return GeneratedImage::select('model')
                ->distinct()
                ->whereNotNull('model')
                ->pluck('model')
                ->toArray();
        });

        $resolutions = \Illuminate\Support\Facades\Cache::remember('image_resolutions', 600, function () {
            return GeneratedImage::select('resolution')
                ->distinct()
                ->whereNotNull('resolution')
                ->pluck('resolution')
                ->toArray();
        });

        // Handle AJAX requests
        if ($request->ajax() || $request->get('ajax')) {
            $tableHtml = view('backend.image_generate.table_content', compact('images'))->render();
            $paginationHtml = '';

            if ($images->hasPages()) {
                $paginationHtml = '<div class="d-flex justify-content-center mt-4">' .
                    $images->appends($request->query())->links('pagination::bootstrap-5')->toHtml() .
                    '</div>';
            }

            return response()->json([
                'html' => $tableHtml,
                'pagination' => $paginationHtml,
                'total' => $total,
                'stats' => $stats
            ]);
        }

        return view('backend.image_generate.manage_admin_dalle_image', compact('images', 'stats', 'models', 'resolutions'));
    }

    // fetchImages() removed - only used in test file, actual admin page uses DalleImageManageAdmin()

    public function exportImages()
    {
        return Excel::download(new GeneratedImagesExport, 'generated_images.xlsx');
    }

    public function ManageFavoriteImage()
    {
        logActivity('Favourite Image', 'Accessed Favourite Image Page');

        // Fetch images that are liked or favorited
        $images = GeneratedImage::where(function ($q) {
            $q->where('favorites', 1)
                ->orWhere('likes', 1);
        })
            ->with('user')
            ->latest()
            ->get();

        // Add full Azure URL
        foreach ($images as $image) {
            $image->image_url = config('filesystems.disks.azure.url')
                . config('filesystems.disks.azure.container') . '/'
                . $image->image;
        }

        // Education Tools Favorites
        $favTools = Favorite::where('user_id', auth()->id())
            ->where('favoritable_type', \App\Models\EducationTools::class)
            ->with('favoritable')
            ->latest()
            ->get();

        foreach ($favTools as $fav) {
            if ($fav->favoritable) {
                $fav->favoritable->image = config('filesystems.disks.azure.url')
                    . config('filesystems.disks.azure.container') . '/'
                    . $fav->favoritable->image;
            }
        }

        //Ai Content Tools Favorites
        $favTemplates = Favorite::where('user_id', auth()->id())
            ->where('favoritable_type', \App\Models\Template::class)
            ->with('favoritable')
            ->latest()
            ->get();

        //Prompt Library Favorites
        $promptLibrary = Favorite::where('user_id', auth()->id())
            ->where('favoritable_type', \App\Models\PromptLibrary::class)
            ->with('favoritable')
            ->latest()
            ->get();

        // Favorites count for templates
        $topTemplates = DB::table('favorites')
            ->select('favoritable_id', DB::raw('COUNT(*) as total'))
            ->where('favoritable_type', 'App\\Models\\Template')
            ->groupBy('favoritable_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $row->model = \App\Models\Template::find($row->favoritable_id);
                return $row;
            });

        // Favorites count for templates
        $topPrompt = DB::table('favorites')
            ->select('favoritable_id', DB::raw('COUNT(*) as total'))
            ->where('favoritable_type', 'App\\Models\\PromptLibrary')
            ->groupBy('favoritable_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $row->model = \App\Models\PromptLibrary::find($row->favoritable_id);
                return $row;
            });

        // Favorites count for templates
        $topEduTool = DB::table('favorites')
            ->select('favoritable_id', DB::raw('COUNT(*) as total'))
            ->where('favoritable_type', 'App\\Models\\EducationTools')
            ->groupBy('favoritable_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $row->model = \App\Models\EducationTools::find($row->favoritable_id);
                return $row;
            });

        return view('backend.image_generate.manage_favorite_dalle_image', compact('images', 'favTools', 'favTemplates', 'promptLibrary', 'topTemplates', 'topEduTool', 'topPrompt'));
    }

    public function UpdateStatus(Request $request)
    {
        $imageId = $request->input('image_id');
        $source = $request->input('source');

        if (!$source || !in_array($source, [GeneratedImage::class, ModelsDalleImageGenerate::class])) {
            return response()->json(['success' => false, 'message' => 'Invalid source provided'], 400);
        }

        $image = $source::find($imageId);

        if (!$image) {
            return response()->json(['success' => false, 'message' => 'Image not found'], 404);
        }

        $image->in_frontend = $image->in_frontend === 'active' ? 'inactive' : 'active';
        $image->save();

        // Clear statistics cache
        \Illuminate\Support\Facades\Cache::forget('image_stats');

        return response()->json(['success' => true, 'message' => 'Image status updated successfully']);
    }

    public function bulkUpdateStatus(Request $request)
    {
        $imageIds = $request->input('image_ids', []);
        $status = $request->input('status'); // 'active' or 'inactive'

        if (empty($imageIds)) {
            return response()->json(['success' => false, 'message' => 'No images selected'], 400);
        }

        if (!in_array($status, ['active', 'inactive'])) {
            return response()->json(['success' => false, 'message' => 'Invalid status'], 400);
        }

        $updated = GeneratedImage::whereIn('id', $imageIds)->update(['in_frontend' => $status]);

        // Clear statistics cache
        \Illuminate\Support\Facades\Cache::forget('image_stats');

        return response()->json([
            'success' => true,
            'message' => "Successfully updated {$updated} image(s)",
            'count' => $updated
        ]);
    }

    public function bulkDeleteImages(Request $request)
    {
        $imageIds = $request->input('image_ids', []);

        if (empty($imageIds)) {
            return response()->json(['success' => false, 'message' => 'No images selected'], 400);
        }

        try {
            // Get images to delete their files from Azure
            $images = GeneratedImage::whereIn('id', $imageIds)->get(['id', 'image', 'model', 'resolution']);

            // Delete from Azure Blob Storage (run in chunks to avoid memory issues)
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $containerName = config('filesystems.disks.azure.container');

            $images->chunk(50)->each(function ($chunk) use ($blobClient, $containerName) {
                foreach ($chunk as $image) {
                    try {
                        $blobClient->deleteBlob($containerName, $image->image);
                    } catch (\Exception $e) {
                        Log::warning("Failed to delete blob: {$image->image}", ['error' => $e->getMessage()]);
                    }
                }
            });

            // Delete from database
            $deleted = GeneratedImage::whereIn('id', $imageIds)->delete();

            // Clear all related caches
            \Illuminate\Support\Facades\Cache::forget('image_stats');
            \Illuminate\Support\Facades\Cache::forget('image_models');
            \Illuminate\Support\Facades\Cache::forget('image_resolutions');

            return response()->json([
                'success' => true,
                'message' => "Successfully deleted {$deleted} image(s)",
                'count' => $deleted
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk delete failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Failed to delete images'], 500);
        }
    }


    // EID CARD
    public function GreetingCard()
    {
        logActivity('Greeting Card', 'accessed Greeting Card');

        $user = Auth::user(); // Get the authenticated user
        $user_id = $user->id;

        // 1. Base SD images (GeneratedImage)
        $generatedImages = GeneratedImage::where('user_id', $user_id)->where('festival', 'yes')->orderBy('id', 'desc')->get();
        foreach ($generatedImages as $image) {
            $image->image_url = config('filesystems.disks.azure.url')
                . config('filesystems.disks.azure.container')
                . '/' . $image->image;
        }

        // 2. DALL·E Images
        $dalleImages = ModelsDalleImageGenerate::withCount(['likes', 'favorites'])
            ->where('user_id', $user_id)
            ->where('festival', 'yes')
            ->orderBy('id', 'desc')
            ->get();
        foreach ($dalleImages as $image) {
            $image->image_url = config('filesystems.disks.azure.url')
                . config('filesystems.disks.azure.container')
                . '/' . $image->image;
        }

        // 4. Merge all images into one collection
        $merged = collect();

        foreach ($dalleImages as $image) {
            $merged->push($image);
        }

        foreach ($generatedImages as $image) {
            $merged->push($image);
        }

        // Optional: sort by created_at or id descending
        $images = $merged->sortByDesc('id')->values();

        return view('backend.image_generate.eid_card', compact('images', 'user'));
    }

    public function GreetingCardGenerate(Request $request)
    {
        $id = Auth::user()->id;
        $user = Auth::user();
        $creditsLeft = Auth::user()->credits_left;

        $card_style = $request->card_select;
        $holidays = $request->holidays;
        $from = $request->from;
        $to = $request->to;

        $apiKey = config('app.openai_api_key');
        $size = '1024x1024';
        $style = 'vivid';
        $quality = 'standard';
        $promptTemplate = "Create a unique and creative greeting card for \"{holiday}\" with a \"{card_style}\" style. Ensure that the card is vivid and has a simple 'wow' design, and includes only the text for the holiday name, 'From \"{from}\"', and 'To \"{to}\"'. No other text should be present on the card. Ensure that 'From' and 'To' are displayed exactly as typed by the user at the bottom of the image. From and to should be alwaays at the bottom of the Image";
        $finalPrompt = str_replace(['{holiday}', '{card_style}', '{from}', '{to}'], [$holidays, $card_style, $from, $to], $promptTemplate);

        $n = 1;

        $response = null;

        if ($creditsLeft >= 1) {

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/images/generations', [
                'model' => 'dall-e-3',
                'prompt' => $finalPrompt,
                'size' => $size,
                'style' => $style,
                'quality' => $quality,
                'n' => $n,
            ]);
            // return $response;
        }
        // DAll-e 3 End


        if ($response !== null) {
            if ($response->successful()) {
                $responseData = $response->json();

                foreach ($responseData['data'] as $imageData) {
                    $imageDataBinary = file_get_contents($imageData['url']);

                    // Create image from blob
                    $sourceImage = imagecreatefromstring($imageDataBinary);

                    // Get image dimensions
                    $sourceWidth = imagesx($sourceImage);
                    $sourceHeight = imagesy($sourceImage);

                    // Calculate new dimensions
                    $targetWidth = $sourceWidth;  // Keep original width
                    $targetHeight = $sourceHeight; // Keep original height

                    // Create new image with the new dimensions
                    $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);

                    // Resize and compress the image
                    imagecopyresampled($targetImage, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
                    ob_start(); // Turn on output buffering
                    imagejpeg($targetImage, null, 75); // Compress and output the image as JPEG
                    $imageDataBinaryCompressed = ob_get_contents(); // Get the compressed image data
                    ob_end_clean(); // Turn off output buffering

                    // Save the compressed image to Azure Blob Storage
                    $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));

                    $source = 'dalle-greeting-card';
                    $userName = Str::slug(auth()->user()->name);
                    $timestamp = now()->format('YmdHis');
                    $imageName = "generated-images/{$source}-{$userName}-{$timestamp}.webp";

                    $containerName = config('filesystems.disks.azure.container');
                    $blobClient->createBlockBlob($containerName, $imageName, $imageDataBinaryCompressed, new CreateBlockBlobOptions());

                    $imagePath = $imageName;

                    // Save image information to database

                    $imageModel = new GeneratedImage();
                    $imageModel->image = $imagePath;
                    $imageModel->user_id = auth()->user()->id;
                    $imageModel->prompt = $finalPrompt;
                    $imageModel->model = 'dall-e-3';
                    $imageModel->resolution = $size;
                    $imageModel->style = $style;
                    $imageModel->festival = 'yes'; // Set Festive Status
                    $imageModel->save();
                }

                // $credits = calculateCredits($size, $quality);
                logActivity('Greeting Card Generate', 'generated a greeting card');
                deductUserTokensAndCredits(0, calculateCredits($size, $quality));
                // User::where('id', $id)->update([
                //     'credits_used' => DB::raw('credits_used + ' . $credits),
                //     'credits_left' => DB::raw('credits_left - ' . $credits),
                //     'images_generated' => DB::raw('images_generated + ' . $n),
                // ]);

                // $newCreditLeft = Auth::user()->credits_left - $credits;
                // $responseData['credit_left'] = $newCreditLeft;

                return  $responseData;
            } else {
                logActivity('Greeting Card Generate', 'failed to generate');
                return response()->json(['error' => 'Failed to generate image'], 500);
            }
        } else {
            logActivity('Greeting Card Generate', 'failed to generate [No condition met]');
            return response()->json(['error' => 'No condition met'], 500);
        }
    }


    // FRontend Single Image Generate
    public function generateSingleImage(Request $request)
    {
        set_time_limit(240);

        $apiKey = config('app.openai_api_key');
        $guest_prompt = $request->input('prompt');
        $prompt = rephrasePromptGuest($guest_prompt);

        $ip = $request->ip();
        $userAgent = substr($request->userAgent(), 0, 255);
        $today = now()->startOfDay();

        // ✅ Restrict guests to 1 image/day
        $alreadyGenerated = DB::table('guest_image_generations')
            ->where('ip_address', $ip)
            ->where('user_agent', $userAgent)
            ->where('generated_at', '>=', $today)
            ->exists();

        if ($alreadyGenerated) {
            return response()->json([
                'message' => 'You have already generated an image today. Please try again tomorrow.'
            ]);
        }

        // === Call OpenAI API ===
        $client = new \GuzzleHttp\Client();
        $response = $client->post('https://api.openai.com/v1/images/generations', [
            'headers' => [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'model' => 'dall-e-3',
                'prompt' => $prompt,
                'n' => 1,
                'size' => '1024x1024',
            ],
        ]);

        $data = json_decode($response->getBody()->getContents(), true);
        $imageUrl = $data['data'][0]['url'] ?? null;

        if (!$imageUrl) {
            return response()->json(['message' => 'Image generation failed.'], 500);
        }

        // ✅ Save guest log
        $guest = DB::table('guest_image_generations')->where('ip_address', $ip)->first();

        if (!$guest) {
            // ✅ New guest → insert with generated_at + user_agent
            DB::table('guest_image_generations')->insert([
                'ip_address'   => $ip,
                'user_agent'   => $userAgent,
                'generated_at' => now(),
                'used_tokens'  => 0,
            ]);
        } else {
            // ✅ Existing guest → only update user_agent, don't touch generated_at or reset token usage
            DB::table('guest_image_generations')
                ->where('ip_address', $ip)
                ->update([
                    'user_agent' => $userAgent,
                    'generated_at' => now(),
                    'updated_at' => now(), // good practice for tracking last seen
                ]);
        }

        // === Download Image ===
        $imageContent = file_get_contents($imageUrl);

        // === Upload to Azure Blob ===
        try {
            $blobClient = \MicrosoftAzure\Storage\Blob\BlobRestProxy::createBlobService(
                config('filesystems.disks.azure.connection_string')
            );

            $source = 'dalle';
            $userName = auth()->check() ? Str::slug(auth()->user()->name) : 'guest';
            $timestamp = now()->format('YmdHis');
            $imageName = "generated-images/{$source}-{$userName}-{$timestamp}.png";

            $containerName = config('filesystems.disks.azure.container');
            $blobClient->createBlockBlob($containerName, $imageName, $imageContent);

            $imagePath = $imageName;

            // === Save record in GeneratedImage table ===
            $imageModel = new \App\Models\GeneratedImage();
            $imageModel->image = $imagePath;
            $imageModel->user_id = auth()->check() ? auth()->id() : 1; // null if guest
            $imageModel->prompt = $prompt;
            $imageModel->model = 'dall-e-3';
            $imageModel->resolution = '1024x1024';
            $imageModel->style = null; // or default value
            $imageModel->save();
        } catch (\Exception $e) {
            Log::error('Error uploading or saving generated image', [
                'error' => $e->getMessage()
            ]);
            return response()->json(['message' => 'Image upload failed.'], 500);
        }

        return response()->json([
            'message' => 'Image generated successfully.',
            'image_url' => $imageUrl,
            'saved_path' => $imagePath,
            'db_record' => $imageModel
        ]);
    }

    // ========================================
    // toggleLike() and toggleFavorite() removed
    // These methods now exist in NewImageGenerationController
    // Old routes using these methods should be removed
    // ========================================

    // Bulk Image
    public function fetchBulkDetails(Request $request)
    {
        $prompts = $request->input('prompts');
        $user = auth()->user();
        $openaiModel = $user->selected_model;
        $client = new \GuzzleHttp\Client();

        // Fetch all subcategories under category_id = 26
        $subcategories = PromptLibrarySubCategory::where('category_id', 26)
            ->pluck('sub_category_name')
            ->toArray();

        // Convert the subcategories array to a comma-separated string
        $subcategoryList = implode(', ', $subcategories);

        $results = [];

        foreach ($prompts as $prompt) {

            // Check if the actual prompt already exists in the PromptLibrary
            $existingPrompt = PromptLibrary::where('actual_prompt', $prompt)->first();

            if ($existingPrompt) {

                // If exists, skip API call and use existing details
                $results[] = [
                    'prompt' => $prompt,
                    'details' => $existingPrompt->description,
                    'promptName' => $existingPrompt->prompt_name,
                    'subcategory' => $existingPrompt->sub_category_id
                ];
                continue; // Skip API call and move to the next prompt
            }

            try {
                $response = $client->post('https://api.openai.com/v1/chat/completions', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . config('app.openai_api_key'),
                        'Content-Type' => 'application/json',
                    ],
                    'json' => [
                        'model' => $openaiModel,
                        'messages' => [
                            [
                                "role" => "system",
                                "content" => "You are a helpful assistant."
                            ],
                            [
                                "role" => "user",
                                "content" => "Generate a brief description, a suggested prompt name, and a subcategory for this prompt: \"$prompt\". Ensure the prompt name is concise, relevant, and SEO-friendly without special characters except 'dash'. The details should also be SEO optimized, free from special characters except 'dash', and have a header '**Details:**'. The subcategory should be one of the following: $subcategoryList. Format the response with three distinct sections: '**Prompt Name:**' followed by the name, '**Details:**' followed by the description, and '**Subcategory:**' followed by the subcategory."
                            ]
                        ],
                    ],
                ]);

                $responseBody = json_decode($response->getBody()->getContents(), true);
                $assistantContent = $responseBody['choices'][0]['message']['content'] ?? '';

                // Extract Prompt Name
                $promptNamePattern = '/\*\*Prompt Name:\*\*\s*(.*?)\s*\*\*Details:\*\*/s';
                $detailsPattern = '/\*\*Details:\*\*\s*(.+)\s*\*\*Subcategory:\*\*/s';
                $subcategoryPattern = '/\*\*Subcategory:\*\*\s*(.+)/s';

                $promptName = '';
                $details = '';
                $subcategory = '';

                if (preg_match($promptNamePattern, $assistantContent, $matches)) {
                    $promptName = trim($matches[1]);
                    $promptName = str_replace('-', ' ', $promptName);
                    $promptName = ucwords($promptName);
                }

                if (preg_match($detailsPattern, $assistantContent, $matches)) {
                    $details = trim($matches[1]);
                }

                if (preg_match($subcategoryPattern, $assistantContent, $matches)) {
                    $subcategory = trim($matches[1]);
                }

                // Fetch subcategory ID from the PromptLibrarySubCategory model
                // Only look for subcategories under category_id = 26
                $subcategoryRecord = PromptLibrarySubCategory::where('sub_category_name', $subcategory)
                    ->where('category_id', 26) // Filter by category_id = 26
                    ->first();

                $subcategoryId = $subcategoryRecord ? $subcategoryRecord->id : null;

                $results[] = [
                    'prompt' => $prompt,
                    'details' => $details,
                    'promptName' => $promptName,
                    'subcategory' => $subcategoryId
                ];
            } catch (\Exception $e) {
                Log::error("Error fetching prompt details: " . $e->getMessage());
                $results[] = [
                    'prompt' => $prompt,
                    'details' => 'Error generating details',
                    'promptName' => 'Error',
                    'subcategory' => null
                ];
            }
        }
        return response()->json($results);
    }

    public function saveBulkPrompts(Request $request)
    {
        $prompts = $request->input('prompts');

        foreach ($prompts as $promptData) {
            $slug = Str::slug($promptData['prompt_name']);
            $actual_prompt = ($promptData['prompt']);

            // Check if the prompt already exists by prompt_name or slug
            $existingPrompt = PromptLibrary::where('actual_prompt', $actual_prompt)
                ->first();

            // If the prompt already exists, skip the insert
            if ($existingPrompt) {
                continue;  // Skip to the next iteration
            }

            // If subcategory ID is null, skip saving this prompt
            if (is_null($promptData['subcategory'])) {
                continue;
            }

            PromptLibrary::create([
                'actual_prompt' => $promptData['prompt'],  // Matches single insert
                'category_id' => 26, // Hardcode category_id = 26
                'sub_category_id' => $promptData['subcategory'], // Use the subcategory ID from the API response
                'description' => $promptData['details'], // Fix: changed 'details' to 'description'
                'prompt_name' => $promptData['prompt_name'],
                'slug' => $slug
            ]);
        }
        return response()->json(['success' => true]);
    }
}
