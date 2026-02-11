<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Expert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Models\AiChat;
use App\Models\AiChatMessage;
use App\Models\ExpertConversation;
use App\Models\ExpertDocument;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use GuzzleHttp\Client;
use OpenAI\Laravel\Facades\OpenAI;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\Title;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\ListItem;
use Intervention\Image\Facades\Image;
use MicrosoftAzure\Storage\Blob\BlobRestProxy;
use MicrosoftAzure\Storage\Blob\Models\CreateBlockBlobOptions;
use Illuminate\Support\Facades\Storage;


class ExpertController extends Controller
{
    public function ExpertAdd()
    {
       $experts = Expert::latest()->get()->groupBy('category');
        return view('backend.expert.expert_add', compact('experts'));
    }

    public function ExpertStore(Request $request)
    {
        $imageName = '';

        $request->validate([
            // ... existing rules ...
            'documents.*' => 'nullable|file|mimes:pdf,doc,docx,txt|max:10240',
        ]);

        if ($image = $request->file('image')) {
            try {
                // Resize and convert to webp
                $resizedImage = Image::make($image)
                    ->resize(1920, null, function ($c) {
                        $c->aspectRatio();
                        $c->upsize();
                    })
                    ->encode('webp', 80);

                // Azure storage setup
                $azureFileName = time() . '-' . uniqid();
                $blobPath = "experts/{$azureFileName}.webp";

                $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                $container = config('filesystems.disks.azure.container');

                // Upload to Azure Blob Storage
                $blobClient->createBlockBlob(
                    $container,
                    $blobPath,
                    $resizedImage->__toString(),
                    new CreateBlockBlobOptions()
                );

                // Save path for DB
                $imageName = $blobPath;

            } catch (\Exception $e) {
                Log::error("Azure upload failed for expert image", ['error' => $e->getMessage()]);
            }
        }

        // Create expert entry
        $slug = Str::slug($request->expert_name);

        $expert_id = Expert::insertGetId([
            'category' => $request->category,
            'domain' => $request->domain,
            'expert_name' => $request->expert_name,
            'character_name' => $request->character_name,
            'slug' => $slug,
            'description' => $request->description,
            'role' => $request->role,
            'expertise' => $request->expertise,
            'active' => '1',
            'image' => $imageName,
            'created_at' => Carbon::now(),
        ]);

        // Handle expert documents
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $extension = strtolower($document->getClientOriginalExtension());
                $expertSlug = Str::slug($request->expert_name); // or use $expert->slug after creating
                $originalName = $document->getClientOriginalName();
                $azureFileName = "expert-documents/{$expertSlug}/{$originalName}";
                $textContent = '';

                // Upload to Azure
                try {
                    $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                    $container = config('filesystems.disks.azure.container');
                    $blobClient->createBlockBlob(
                        $container,
                        $azureFileName,
                        file_get_contents($document->getRealPath())
                    );

                    // Extract text from supported documents
                    if (in_array($extension, ['pdf', 'doc', 'docx'])) {
                        $tempPath = $document->storeAs('temp', uniqid() . '.' . $extension);
                        $fullPath = storage_path("app/{$tempPath}");

                        if ($extension === 'pdf') {
                            $parser = new PdfParser();
                            $pdf = $parser->parseFile($fullPath);
                            $textContent = $pdf->getText();
                        } else {
                            $phpWord = WordIOFactory::load($fullPath);
                            $textContent = $this->extractWordText($phpWord);
                        }
                        $textContent = substr($textContent, 0, 8000); // Limit content length
                        Storage::delete($tempPath);
                    }
                } catch (\Exception $e) {
                    Log::error("Document upload failed: " . $e->getMessage());
                    continue;
                }

                // Store document metadata
                ExpertDocument::create([
                    'expert_id' => $expert_id,
                    'file_path' => $azureFileName,
                    'file_name' => $document->getClientOriginalName(),
                    'content' => $textContent,
                ]);
            }
        }

        return redirect()->back()->with([
            'message' => 'Expert Added Successfully',
            'alert-type' => 'success'
        ]);
    }

    private function extractWordText($phpWord)
    {
        $text = '';
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $text .= $element->getText() . "\n";
                } elseif (method_exists($element, 'getElements')) {
                    foreach ($element->getElements() as $child) {
                        if (method_exists($child, 'getText')) {
                            $text .= $child->getText();
                        }
                    }
                }
            }
        }
        return $text;
    }


    // CHAT
    public function index()
    {
        $experts = Expert::latest()->get();

        // Append the full Azure URL to each image
        foreach ($experts as $expert) {
            if (!empty($expert->image)) {
                $expert->image = rtrim(config('filesystems.disks.azure.url'), '/') . '/' 
                    . trim(config('filesystems.disks.azure.container'), '/') . '/' 
                    . ltrim($expert->image, '/');
            }
        }

        return view('backend.expert.expert_manage', compact('experts'));
    }

    public function ExpertEdit($slug)
    {
        $expert = Expert::where('slug', $slug)->firstOrFail();

        if (!empty($expert->image)) {
            $expert->image = rtrim(config('filesystems.disks.azure.url'), '/') . '/' 
                . trim(config('filesystems.disks.azure.container'), '/') . '/' 
                . ltrim($expert->image, '/');
        }

        $documents = ExpertDocument::where('expert_id', $expert->id)->get();

        // Generate public URLs
        $container = config('filesystems.disks.azure.container');
        $accountName = env('AZURE_STORAGE_NAME');
        $documents->transform(function ($doc) use ($accountName, $container) {
            $doc->url = "https://{$accountName}.blob.core.windows.net/{$container}/{$doc->file_path}";
            return $doc;
        });


        return view('backend.expert.expert_edit', compact('expert', 'documents'));
    }

    public function ExpertUpdate(Request $request, $id)
    {
        $expert = Expert::findOrFail($id);

        $imageName = $expert->image;
        
        // Handle image removal
        if ($request->has('remove_image') && $request->remove_image == '1') {
            // Delete from Azure if image exists
            if ($expert->image) {
                try {
                    $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                    $container = config('filesystems.disks.azure.container');
                    $blobClient->deleteBlob($container, $expert->image);
                } catch (\Exception $e) {
                    Log::error("Failed to delete image from Azure: " . $e->getMessage());
                }
            }
            $imageName = null;
        }
        // Handle new image upload
        elseif ($image = $request->file('image')) {
            // Delete old image from Azure if it exists
            if ($expert->image) {
                try {
                    $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                    $container = config('filesystems.disks.azure.container');
                    $blobClient->deleteBlob($container, $expert->image);
                } catch (\Exception $e) {
                    Log::error("Failed to delete old image from Azure: " . $e->getMessage());
                }
            }

            // Upload new image
            $resizedImage = Image::make($image)
                ->resize(1920, null, function ($c) {
                    $c->aspectRatio();
                    $c->upsize();
                })
                ->encode('webp', 80);

            $azureFileName = time() . '-' . uniqid();
            $blobPath = "experts/{$azureFileName}.webp";

            try {
                $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                $container = config('filesystems.disks.azure.container');

                $blobClient->createBlockBlob(
                    $container,
                    $blobPath,
                    $resizedImage->__toString(),
                    new CreateBlockBlobOptions()
                );

                $imageName = $blobPath;
            } catch (\Exception $e) {
                Log::error("Failed to upload new image to Azure: " . $e->getMessage());
                return redirect()->back()->with([
                    'message' => 'Failed to upload image',
                    'alert-type' => 'error'
                ]);
            }
        }

        $slug = Str::slug($request->expert_name);

        $expert->update([
            'category' => $request->category,
            'domain' => $request->domain,
            'expert_name' => $request->expert_name,
            'character_name' => $request->character_name,
            'slug' => $slug,
            'description' => $request->description,
            'role' => $request->role,
            'expertise' => $request->expertise,
            'image' => $imageName,
            'updated_at' => Carbon::now(),
        ]);

        // Handle new documents
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $document) {
                $extension = strtolower($document->getClientOriginalExtension());
                $expertSlug = Str::slug($request->expert_name);
                $originalName = $document->getClientOriginalName();
                $azureFileName = "expert-documents/{$expertSlug}/{$originalName}";
                $textContent = '';

                try {
                    $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
                    $container = config('filesystems.disks.azure.container');
                    $blobClient->createBlockBlob(
                        $container,
                        $azureFileName,
                        file_get_contents($document->getRealPath())
                    );

                    if (in_array($extension, ['pdf', 'doc', 'docx'])) {
                        $tempPath = $document->storeAs('temp', uniqid() . '.' . $extension);
                        $fullPath = storage_path("app/{$tempPath}");

                        if ($extension === 'pdf') {
                            $parser = new PdfParser();
                            $pdf = $parser->parseFile($fullPath);
                            $textContent = $pdf->getText();
                        } else {
                            $phpWord = WordIOFactory::load($fullPath);
                            $textContent = $this->extractWordText($phpWord);
                        }

                        $textContent = substr($textContent, 0, 8000);
                        Storage::delete($tempPath);
                    }
                } catch (\Exception $e) {
                    Log::error("Document upload failed: " . $e->getMessage());
                    continue;
                }

                ExpertDocument::create([
                    'expert_id' => $expert->id,
                    'file_path' => $azureFileName,
                    'file_name' => $document->getClientOriginalName(),
                    'content' => $textContent,
                ]);
            }
        }

        return redirect()->back()->with([
            'message' => 'Expert Updated Successfully',
            'alert-type' => 'success'
        ]);
    }

    public function ExpertDelete($id)
    {
        $expert = Expert::findOrFail($id);

        if (file_exists('backend/uploads/expert/' . $expert->image)) {
            unlink('backend/uploads/expert/' . $expert->image); // Delete the image
        }

        $expert->delete();

        $notification = array(
            'message' => 'Expert Deleted Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function deleteDocument($id)
    {
        $doc = ExpertDocument::findOrFail($id);

        try {
            $blobClient = BlobRestProxy::createBlobService(config('filesystems.disks.azure.connection_string'));
            $container = config('filesystems.disks.azure.container');
            $blobClient->deleteBlob($container, $doc->file_path);
        } catch (\Exception $e) {
            Log::error("Azure deletion failed: " . $e->getMessage());
        }

        $doc->delete();

        return back()->with('message', 'Document deleted successfully');
    }


    // Trasncribe
    public function transcribeSpeech(Request $request)
    {
        try {
            // Check if audio is received
            if (!$request->hasFile('audio')) {
                return response()->json(['error' => 'No audio received'], 400);
            }

            $audioFile = $request->file('audio');
            Log::info('Received Audio File', [
                'Original Name' => $audioFile->getClientOriginalName(),
                'Mime Type' => $audioFile->getMimeType(),
                'Size' => $audioFile->getSize()
            ]);

            // Send file to OpenAI Whisper API
            $client = new Client();
            $response = $client->post('https://api.openai.com/v1/audio/transcriptions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . config('app.openai_api_key'),
                ],
                'multipart' => [
                    ['name' => 'model', 'contents' => 'whisper-1'],
                    ['name' => 'file', 'contents' => fopen($audioFile->getPathname(), 'r'), 'filename' => $audioFile->getClientOriginalName()],
                    ['name' => 'response_format', 'contents' => 'text'],
                ],
            ]);

            $transcription = $response->getBody()->getContents();
            Log::info('Transcription Response', ['response' => $transcription]);

            return response()->json(['transcription' => $transcription]);

        } catch (\Exception $e) {
            Log::error('Transcription Error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal Server Error'], 500);
        }
    }

    public function transcribe()
        {
            return view('backend.common.trsnacribe');
        }

}
