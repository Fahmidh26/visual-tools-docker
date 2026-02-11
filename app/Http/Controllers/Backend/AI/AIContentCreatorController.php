<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\TemplateCategory;
use App\Models\Template;
use App\Models\EducationTools;
use App\Models\RatingTemplate;
use App\Models\RequestModuleFeedback;
use App\Models\SectionDesign;
use App\Models\TemplateGeneratedContent;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenAI;
use GuzzleHttp\Client;
use Parsedown;

class AIContentCreatorController extends Controller
{

    public function updateDesign(Request $request)
    {
        // Update 'how_it_works' section if its form is submitted
        if ($request->has('how_it_works')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'how_it_works'],
                ['selected_design' => $request->input('how_it_works_design')]
            );
        }

        // Update 'banner' section if its form is submitted
        if ($request->has('banner')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'banner'],
                ['selected_design' => $request->input('banner_design')]
            );
        }

        // Update 'features' section if its form is submitted
        if ($request->has('features')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'features'],
                ['selected_design' => $request->input('features_design')]
            );
        }

        // Update 'services' section if its form is submitted
        if ($request->has('services')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'services'],
                ['selected_design' => $request->input('services_design')]
            );
        }

        // Update 'image_generate' section if its form is submitted
        if ($request->has('image_generate')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'image_generate'],
                ['selected_design' => $request->input('image_generate_design')]
            );
        }

        // Update 'image_slider' section if its form is submitted
        if ($request->has('image_slider')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'image_slider'],
                ['selected_design' => $request->input('image_slider_design')]
            );
        }

        // Update 'image_gallery' section if its form is submitted
        if ($request->has('image_gallery')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'image_gallery'],
                ['selected_design' => $request->input('image_gallery_design')]
            );
        }

        // Update 'content_creator' section if its form is submitted
        if ($request->has('content_creator')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'content_creator'],
                ['selected_design' => $request->input('content_creator_design')]
            );
        }

        // Update 'prompt_library' section if its form is submitted
        if ($request->has('prompt_library')) {
            SectionDesign::updateOrCreate(
                ['section_name' => 'prompt_library'],
                ['selected_design' => $request->input('prompt_library_design')]
            );
        }

        return redirect()->back()->with('success', 'Design updated successfully.');
    }

    public function getDesign()
    {
        $sectionDesigns = SectionDesign::get()->keyBy('section_name');
        return view('backend.designs.design_select_form', compact('sectionDesigns'));
    }

    // Custom Template Category
    public function AIContentCreatorCategoryAdd()
    {
        $categories = TemplateCategory::orderBy('id', 'ASC')->get();
        return view('backend.ai_content_creator.category', compact('categories'));
    }

    public function AIContentCreatorCategoryStore(Request $request)
    {
        flash()->success('Operation completed successfully.');

        $TemplateCategory = TemplateCategory::insertGetId([

            'category_name' => $request->category_name,
            'category_icon' => $request->category_icon,
            'created_at' => Carbon::now(),

        ]);

        return redirect()->back()->with('success', 'Template Saved Successfully');
    }

    public function AIContentCreatorCategoryEdit($id)
    {
        $categories = TemplateCategory::orderBy('id', 'ASC')->get();
        $category = TemplateCategory::findOrFail($id);
        return view('backend.ai_content_creator.category_edit', compact('category', 'categories'));
    }


    public function AIContentCreatorCategoryUpdate(Request $request)
    {
        $id = $request->id;

        TemplateCategory::findOrFail($id)->update([
            'category_name' => $request->category_name,
            'category_icon' => $request->category_icon,
            'updated_at' => Carbon::now(),

        ]);

        $notification = array(
            'message' => 'Category Updated Successfully',
            'alert-type' => 'info'
        );

        return redirect()->back()->with($notification);
    } // end method 


    public function AIContentCreatorCategoryDelete($id)
    {
        $category = TemplateCategory::findOrFail($id);

        TemplateCategory::findOrFail($id)->delete();

        $notification = array(
            'message' => 'Category Deleted Successfully',
            'alert-type' => 'info'
        );

        return redirect()->route('aicontentcreator.category.add')->with($notification);
    } // end method

    // Custom Template
    public function AIContentCreatorAdd()
    {
        $categories = TemplateCategory::latest()->get();
        return view('backend.ai_content_creator.aicontentcreator_add', compact('categories'));
    }

    public function AIContentCreatorStore(Request $request)
    {

        // dd($request);
        // Validate the incoming request
        $validatedData = $request->validate([
            'template_name' => 'required|string',
            'icon' => 'nullable|string',
            'category_id' => 'required|exists:template_categories,id',
            'description' => 'nullable|string',
            'input_types' => 'required|array',
            'input_names' => 'required|array',
            'input_labels' => 'required|array',
            'input_placeholders' => 'required|array',
            'input_required' => 'required|array',
            'select_options' => 'nullable|array', 
            'prompt' => 'nullable|string',
        ]);

        $slug = Str::slug($validatedData['template_name']);

        // Create a new Template instance
        $templateInput = new Template();
        $templateInput->template_name = $validatedData['template_name'];
        $templateInput->slug = $slug;
        $templateInput->icon = $validatedData['icon'];
        $templateInput->category_id = $validatedData['category_id'];
        $templateInput->description = $validatedData['description'];
        $templateInput->input_types = json_encode($validatedData['input_types']);
        $templateInput->input_names = json_encode($validatedData['input_names']);
        $templateInput->input_labels = json_encode($validatedData['input_labels']);
        $templateInput->input_placeholders = json_encode($validatedData['input_placeholders']);
        $templateInput->input_required = json_encode($validatedData['input_required']);

        // Add input_options for select fields (only if provided)
        $select_options = [];
        if (isset($validatedData['select_options'])) {
            $select_options = $validatedData['select_options']; // Get the options for select input types
        }
        $templateInput->input_options = json_encode($select_options); // Save as JSON
    
        $templateInput->prompt = $validatedData['prompt'];
        $templateInput->total_word_generated = '0';
        $templateInput->blog_link = $request->blog_link;

        // Save the TemplateInput instance
        $templateInput->save();


        $notification = array(
            'message' => 'Settings Changed Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AIContentCreatorEdit($slug)
    {
        $categories = TemplateCategory::orderBy('id', 'ASC')->get();
        $template = Template::where('slug', $slug)->firstOrFail();

        $templateInputs = json_decode($template->input_types, true);
        $inputNames = json_decode($template->input_names, true);
        $inputLabels = json_decode($template->input_labels, true);
        $inputPlaceholders = json_decode($template->input_placeholders, true);
        $inputRequired = json_decode($template->input_required, true);
        $inputOptions = json_decode($template->input_options, true);

        $templateInputsArray = [];
        foreach ($templateInputs as $index => $type) {
            $templateInputsArray[] = [
                'type' => $type,
                'name' => $inputNames[$index] ?? '',
                'label' => $inputLabels[$index] ?? '',
                'placeholder' => $inputPlaceholders[$index] ?? '',
                'options' => $inputOptions[$index] ?? '',
                'required' => $inputRequired[$index] ?? 1,
            ];
        }
        return view('backend.ai_content_creator.aicontentcreator_edit', compact('template', 'categories', 'templateInputsArray'));
    }

    public function AIContentCreatorUpdate(Request $request)
    {
        $id = $request->id;

        $validatedData = $request->validate([
            'template_name' => 'required|string',
            'icon' => 'nullable|string',
            'category_id' => 'required|exists:template_categories,id',
            'description' => 'nullable|string',
            'input_types' => 'required|array',
            'input_names' => 'required|array',
            'input_labels' => 'required|array',
            'input_placeholders' => 'required|array',
            'input_required' => 'required|array',
            'select_options' => 'nullable|array', 
            'prompt' => 'nullable|string',
        ]);

        $template = Template::findOrFail($id);
        $template->template_name = $validatedData['template_name'];
        $template->icon = $validatedData['icon'];
        $template->category_id = $validatedData['category_id'];
        $template->description = $validatedData['description'];
        $template->input_types = json_encode($validatedData['input_types']);
        $template->input_names = json_encode($validatedData['input_names']);
        $template->input_labels = json_encode($validatedData['input_labels']);
        $template->input_placeholders = json_encode($validatedData['input_placeholders']);
        $template->input_required = json_encode($validatedData['input_required']);

         // Add input_options for select fields (only if provided)
         $select_options = [];
         if (isset($validatedData['select_options'])) {
             $select_options = $validatedData['select_options']; // Get the options for select input types
         }
         $template->input_options = json_encode($select_options); // Save as JSON

        $template->prompt = $validatedData['prompt'];
        $template->blog_link = $request->blog_link;
        $template->video_link = $request->video_link;
        $template->inFrontEnd = $request->inFrontEnd;
        $template->save();

        return redirect()->back()->with('success', 'Template updated successfully');
    } // end method
    
    public function AIContentCreatorDelete($id)
    {
        $aiContentCreator = Template::findOrFail($id);
        $aiContentCreator->delete();
        $notification = array(
            'message' => 'AI Content Creator Deleted Successfully',
            'alert-type' => 'success'
        );

        return redirect()->back()->with($notification);
    }

    public function AIContentCreatorManage()
    {
        logActivity('AI Content Creator', 'accessed AI Content Creator');

        $templates = Template::orderby('id', 'asc')->get();

        // Sort so accessible tools come first
        $templates = $templates->sortByDesc(function ($template) {
            return auth()->user()->hasTemplateAccess($template->id);
        })->values(); // reindex to avoid gaps

        $templatecategories = TemplateCategory::latest()->get();
        $userRatings = [];
        $userFeedbacks = [];

        if (auth()->check()) {
            $userRatings = RatingTemplate::where('user_id', auth()->id())
                ->pluck('rating', 'template_id')
                ->toArray();

                // Fetch feedbacks related to the user
                $userRequestFeedbacks = RequestModuleFeedback::where('user_id', auth()->id())
                ->orderBy('created_at', 'desc')
                ->get();

                $hasPendingFeedback = RequestModuleFeedback::where('user_id', auth()->id())
                ->where('status', 'Pending')
                ->exists();
        }

        return view('backend.ai_content_creator.aicontentcreator_manage', compact('templates', 'templatecategories', 'userRatings','userRequestFeedbacks','hasPendingFeedback'));
    }

    public function AIContentCreatorView($slug)
    {
        // Find the template by slug
        $Template = Template::where('slug', $slug)->firstOrFail();

          // Fetch latest 5 examples for this tool
        $examples = TemplateGeneratedContent::where('template_id', $Template->id)
            ->where('is_example', true)
            ->latest()
            ->take(5)
            ->get();

            $parsedown = new Parsedown();

           foreach ($examples as $example) {
                $example->formatted_content = $parsedown->text($example->generated_content);
            }
        // Log the activity with the template name
        logActivity('AI Content Creator', 'accessed AI Content Creator View for template: ' . $Template->template_name);

        // Convert JSON strings to arrays
        $inputTypes = json_decode($Template->input_types, true);
        $inputNames = json_decode($Template->input_names, true);
        $inputLabels = json_decode($Template->input_labels, true);
        $inputPlaceholders = json_decode($Template->input_placeholders, true);
        $inputRequired = json_decode($Template->input_required, true);
        $inputOptions = json_decode($Template->input_options, true);

        $content = '';

        return view('backend.ai_content_creator.aicontentcreator_view', compact('Template', 'examples', 'inputTypes', 'inputOptions', 'inputNames', 'inputLabels', 'inputPlaceholders', 'inputRequired', 'content'));
    }

    // Extract Image from Prompt
    public function AIContentCreatorExtractPromptAndGenerate()
    {
        $apiKey = config('services.stable_diffusion.api_key');
        return view('backend.ai_content_creator.aicontentcreator_image_generate_view',compact('apiKey'));
    }

    public function AIContentCreatorSEOUpdate(Request $request)
    {
        $id = $request->id;

        $validatedData = $request->validate([
            'page_title' => 'nullable|string',          
            'page_description' => 'nullable|string', 
            'page_tagging' => 'nullable|string', 
        ]);

        $template = Template::findOrFail($id);
      
        $template->page_title = $validatedData['page_title'] ?? null;
        $template->page_description = $validatedData['page_description'] ?? null;
        $template->page_tagging = $validatedData['page_tagging'] ?? null;        
        $template->save();

        return redirect()->back()->with('success', 'Template SEO updated successfully');
    } // end method 

    // SEO AUTO FILL with AI
    public function fetchTemplate(Request $request, $id, $modelType)
    { 
        // Define the allowed models and their field mappings
        $allowedModels = [
            'aicontent' => [
                'class' => Template::class,
                'name_field' => 'template_name',
                'description_field' => 'description',
            ],
            'education' => [
                'class' => EducationTools::class,
                'name_field' => 'name',
                'description_field' => 'details',
            ],
        ];

        // Validate if the provided model type exists
        if (!isset($allowedModels[$modelType])) {
            return response()->json(['success' => false, 'message' => 'Invalid model type.'], 400);
        }

        // Fetch the record dynamically
        $modelConfig = $allowedModels[$modelType];
        $modelClass = $modelConfig['class'];
        $record = $modelClass::find($id);

        if (!$record) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        // Extract relevant fields dynamically based on the model type
        $nameField = $modelConfig['name_field'];
        $descriptionField = $modelConfig['description_field'];

        $template_name = $record->$nameField ?? 'Unknown Name';
        $description = $record->$descriptionField ?? 'No description available';
       
        $user = auth()->user();
        $openaiModel = $user->selected_model;

        $client = new Client();
              $response = $client->post('https://api.openai.com/v1/chat/completions', [
                  'headers' => [
                      'Authorization' => 'Bearer ' . config('app.openai_api_key'),
                      'Content-Type' => 'application/json',
                  ],
                  'json' => [
                      'model' => $openaiModel,
                      'messages' => [  // Corrected here
                         [
                            "role" => "system", 
                            "content" => "You are an SEO assistant."
                        ],
                        [
                            "role" => "user", 
                            "content" => "Generate an SEO title not more than 60 characters, description not more than 160 characters and relevant 20 tags which are comma separated for $template_name and to describe it is $description. The header for the Title should be '**SEO Title:**', the header for Description should be '**SEO Description:**', and the header for the Tags should be '**Relevant Tags:**'"
                        ]
                    ],
                  ],
              ]);

            // Decode the response to get a more readable format
            $responseBody = json_decode($response->getBody()->getContents(), true);

            $totalTokens = $responseBody['usage']['total_tokens'];
            deductUserTokensAndCredits($totalTokens, 0, $openaiModel);

            // Log the entire raw API response for debugging
            Log::info('OpenAI API Full Response: ', ['response' => $responseBody]);

            // Correctly extract the assistant's response content
            $assistantContent = $responseBody['choices'][0]['message']['content'] ?? 'No content generated';

            // Log the raw content generated by the assistant
            Log::info('Assistant Content: ', ['content' => $assistantContent]);

            // Update the regex to correctly match the title and description
            preg_match('/\*\*SEO Title:\*\*\s*(.*)/', $assistantContent, $titleMatches);
            preg_match('/\*\*SEO Description:\*\*\s*(.*)/', $assistantContent, $descriptionMatches);

            // For tags, match the tag section after "Relevant Tags"
            preg_match('/\*\*Relevant Tags:\*\*\s*(.*)$/s', $assistantContent, $tagsMatches);

            // Get the title, description, and tags if matches are found
            $seoTitle = $titleMatches[1] ?? 'No title generated';
            $seoDescription = $descriptionMatches[1] ?? 'No description generated';

            // For tags, keep them as a comma-separated string without trimming spaces
            $seoTags = $tagsMatches[1] ?? 'No tags generated';

            // Log the parsed title, description, and tags for debugging
            Log::info('Parsed SEO Title: ', ['title' => $seoTitle]);
            Log::info('Parsed SEO Description: ', ['description' => $seoDescription]);
            Log::info('Parsed SEO Tags: ', ['tags' => $seoTags]);

            // Return the response with title, description, and tags
            return response()->json([
                'success' => true,
                'seo_title' => $seoTitle,
                'seo_description' => $seoDescription,
                'seo_tags' => $seoTags,
            ]);
    }

    // Generate Using Open AI
    public function AIContentCreatorgenerate(Request $input)
    {
        if (!userHasTokensLeft()) {
            return response()->json(['error' => 'Not enough tokens. Please upgrade your plan.'], 403);
        }

        set_time_limit(300); // Increase to 5 minutes

        $template_id = $input->template_id;
        $user = auth()->user();
        $openaiModel = getModelForModule('ai_content_creator') ?: (app('siteSettings')->default_model);

        // $openaiModel = $user->selected_model;
        $template = Template::find($template_id);
        $points = $input->points ?? 1;
        $language = $input->language ?? 'English';
        $max_result_length_value = intval($input->max_result_length_value ?? 100);
        $temperature_value = floatval($input->temperature_value ?? 0);
        $top_p_value = floatval($input->top_p_value ?? 1);
        $frequency_penalty_value = floatval($input->frequency_penalty_value ?? 0);
        $presence_penalty_value = floatval($input->presence_penalty_value ?? 0);
        $tone = $input->tone ?? 'professional';
        $creative_level = $input->creative_level ?? 'High';
        $style = $input->style ?? null;
        $apiKey = config('app.openai_api_key');
        $client = OpenAI::client($apiKey);

        // Handle Global File Upload (Keep existing)
        $fileContent = '';
        if ($input->hasFile('attachment') && $input->file('attachment')->isValid()) {
            $file = $input->file('attachment');
            $allowedExtensions = ['pdf', 'doc', 'docx', 'txt'];
            
            if (in_array($file->getClientOriginalExtension(), $allowedExtensions)) {
                // Read the file content
                if ($file->getClientOriginalExtension() === 'txt') {
                    $fileContent = file_get_contents($file->getPathname());
                } elseif (in_array($file->getClientOriginalExtension(), ['doc', 'docx'])) {
                    $reader = \PhpOffice\PhpWord\IOFactory::createReader('Word2007');
                    $phpWord = $reader->load($file->getPathname());
                    $fileContent = '';
                    foreach ($phpWord->getSections() as $section) {
                        foreach ($section->getElements() as $element) {
                            if (method_exists($element, 'getText')) {
                                $fileContent .= $element->getText() . " ";
                            }
                        }
                    }
                } elseif ($file->getClientOriginalExtension() === 'pdf') {
                    $parser = new \Smalot\PdfParser\Parser();
                    $pdf = $parser->parseFile($file->getPathname());
                    $fileContent = $pdf->getText();
                }
            } else {
                return response()->json(['error' => 'Invalid file type. Only PDF, DOC, DOCX, and TXT are allowed.'], 400);
            }
        }

        // Integrate File Content into the Prompt
        $prompt = $input->prompt;

        // Add language and tone details
        $prompt .= "\n\nWrite in {$language} language. Creativity level should be {$creative_level}. The tone of voice should be {$tone}.";

        // Add variations if necessary
        if ($points > 1) {
            $prompt .= " Write {$points} variations about it. Do not write translations.";
        }

        // Add style if applicable
        if (!empty($input->style)) {
            $prompt .= " The image style should be {$input->style}.";
        }

        // Add emoji usage if enabled
        if ($input->emoji == 1) {
            $prompt .= " Use proper emojis.";
        }

        // Only append global file content if available
        if (!empty($fileContent)) {
            $prompt .= "\n\nAnalyze the following file content and generate insights:\n" . $fileContent;
        }

        // Handle individual textarea attachments (NEW FUNCTIONALITY)
        $inputTypes = json_decode($template->input_types);
        $inputNames = json_decode($template->input_names);
        $inputPlaceholders = json_decode($template->input_placeholders);

        foreach ($input->except(['_token', 'template_id', 'points', 'language', 'max_result_length_value', 'temperature_value', 'top_p_value', 'frequency_penalty_value', 'presence_penalty_value', 'tone', 'creative_level', 'style', 'emoji', 'attachment', 'project_id', 'max_completion_tokens']) as $key => $value) {
            
            // Handle textarea attachments
            if (strpos($key, 'textarea_attachment_') === 0) {
                continue; // Skip these, they'll be handled below
            }

            // Find the input type for this field
            $inputIndex = null;
            foreach ($inputNames as $index => $name) {
                if ($name === $key) {
                    $inputIndex = $index;
                    break;
                }
            }

            if ($inputIndex !== null && isset($inputTypes[$inputIndex]) && $inputTypes[$inputIndex] === 'textarea') {
                $attachmentKey = 'textarea_attachment_' . $inputIndex;
                Log::info("Checking for textarea attachment with key: $attachmentKey");

                if ($input->hasFile($attachmentKey)) {
                    $files = $input->file($attachmentKey); // this is an array now
                    $allText = [];

                    foreach ($files as $file) {
                        Log::info("Textarea file uploaded", [
                            'name' => $file->getClientOriginalName(),
                            'mime' => $file->getMimeType(),
                            'size' => $file->getSize(),
                        ]);

                        $ext = strtolower($file->getClientOriginalExtension());
                        $text = '';

                        if ($ext === 'pdf') {
                            try {
                                $parser = new \Smalot\PdfParser\Parser();
                                $pdf = $parser->parseFile($file->getRealPath());
                                $text = $pdf->getText();
                            } catch (\Exception $e) {
                                Log::error("PDF parse failed: " . $e->getMessage());
                                $text = "[Attached PDF: " . $file->getClientOriginalName() . "]";
                            }
                        } elseif (in_array($ext, ['txt', 'md'])) {
                            $text = file_get_contents($file->getRealPath());
                        } elseif (in_array($ext, ['doc', 'docx'])) {
                            try {
                                $phpWord = \PhpOffice\PhpWord\IOFactory::load($file->getRealPath());
                                $tempFile = tempnam(sys_get_temp_dir(), 'word');
                                \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML')->save($tempFile);
                                $html = file_get_contents($tempFile);
                                unlink($tempFile);
                                $text = strip_tags($html);
                            } catch (\Exception $e) {
                                Log::error("DOC/DOCX parse failed: " . $e->getMessage());
                                $text = "[Attached Word file: " . $file->getClientOriginalName() . "]";
                            }
                        } elseif (str_starts_with($file->getMimeType(), 'image/')) {
                            try {
                                // Convert to base64
                                $imageData = base64_encode(file_get_contents($file->getRealPath()));

                                // Send to GPT-4o Vision for extraction
                                $visionResponse = $client->chat()->create([
                                    "model" => "gpt-4o",
                                    "messages" => [
                                        ["role" => "system", "content" => "You are an assistant that extracts useful text and descriptions from images for content creation purposes."],
                                        ["role" => "user", "content" => [
                                            ["type" => "text", "text" => "Extract and describe the content of this image clearly and concisely."],
                                            ["type" => "image_url", "image_url" => [
                                                "url" => "data:{$file->getMimeType()};base64,{$imageData}",
                                                "detail" => "high"
                                            ]]
                                        ]]
                                    ]
                                ]);

                                $imageDescription = $visionResponse['choices'][0]['message']['content'] ?? '';
                                Log::info("Image analysis result: " . $imageDescription);
                                if (!empty($imageDescription)) {
                                    $text = "[Image: " . $file->getClientOriginalName() . "] " . $imageDescription;
                                } else {
                                    $text = "[Attached image: " . $file->getClientOriginalName() . "]";
                                }
                            } catch (\Exception $e) {
                                Log::error("Image analysis failed: " . $e->getMessage());
                                $text = "[Attached image: " . $file->getClientOriginalName() . "]";
                            }
                        } else {
                            $text = "[Attached file: " . $file->getClientOriginalName() . "]";
                        }

                        $allText[] = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
                    }

                    // Combine all file contents for this textarea
                    $value = implode("\n\n", $allText);
                }

                // Handle URL search for textarea inputs (if placeholder contains "search")
                $placeholder = $inputPlaceholders[$inputIndex] ?? '';
                if (stripos($placeholder, 'search') !== false && filter_var($value, FILTER_VALIDATE_URL)) {
                    try {
                        $searchUrl = $value;
                        
                        // Use GPT-4o-search-preview to fetch ideas from the URL
                        $searchResponse = $client->chat()->create([
                            'model' => 'gpt-4o-search-preview',
                            'messages' => [
                                ['role' => 'system', 'content' => 'You are a helpful assistant. Fetch key ideas or concepts from the provided URL. Summarize concisely.'],
                                ['role' => 'user', 'content' => "URL: $searchUrl"]
                            ],
                        ]);

                        $ideas = $searchResponse['choices'][0]['message']['content'] ?? '';
                        if (!empty($ideas)) {
                            $value = "Ideas from $searchUrl: $ideas";
                            Log::info('Ideas fetched from web search: ' . $ideas);
                        }

                    } catch (\Exception $e) {
                        Log::error("Web search for $searchUrl failed: " . $e->getMessage());
                    }
                }
            }

            // Replace placeholders in prompt
            $name = '{' . $key . '}';
            if (!is_null($value) && !is_null($name)) {
                $prompt = str_replace($name, $value, $prompt);
            } else {
                $data = [
                    'status'  => 400,
                    'success' => false,
                    'message' => 'Your input does not match with the custom prompt',
                ];
                return $data;
            }
        }

        // Estimate the number of tokens in the prompt
        $promptTokens = ceil(strlen($prompt) / 4); // Average token length is around 4 characters
        $maxTokens = min($max_result_length_value, 8192 - $promptTokens); // Ensure total tokens do not exceed 8192

        if ($promptTokens + $maxTokens > 8192) {
            return response()->json(['error' => 'The prompt is too long. Please reduce the prompt length.'], 400);
        }

        // Prepare messages for chat completions endpoint
        $messages = 
        [
            [
                'role' => 'system', 
                'content' => 'You are a helpful assistant.'
            ],

            [
                'role' => 'user', 
                'content' => $prompt
            ],
        ];

        // Initialize the OpenAI client and request parameters
        $result = $client->chat()->create([
            "model" => $openaiModel,
            // "temperature" => floatval($temperature_value),
            "top_p" => floatval($top_p_value),
            "frequency_penalty" => floatval($frequency_penalty_value),
            "presence_penalty" => floatval($presence_penalty_value),
            'max_completion_tokens' => $maxTokens,
            'messages' => $messages,
        ]);

        $completionTokens = $result->usage->completionTokens;
        $totalTokens = $result->usage->totalTokens;

        // Process the response
        $content = trim($result['choices'][0]['message']['content']);
        $char_count = strlen($content);
        $num_tokens = ceil($char_count / 4);
        $num_words = str_word_count($content);
        $num_characters = strlen($content);

        if ($user->tokens_left <= 0) {
                return response()->json(0);
            } else {
                deductUserTokensAndCredits($totalTokens, 0, $openaiModel);

                Template::where('id', $template->id)->update([
                    'total_word_generated' => DB::raw('total_word_generated + ' . $num_words),
                ]);

                // Limit the saved generated contents per template
                $userGeneratedContentsCount = TemplateGeneratedContent::where('user_id', $user->id)
                    ->where('template_id', $template_id)
                    ->count();

                if ($userGeneratedContentsCount >= 3) {
                    TemplateGeneratedContent::where('user_id', $user->id)
                        ->where('template_id', $template_id)
                        ->orderBy('created_at', 'asc')
                        ->first()
                        ->delete();
                }

                $inputs = [];
                $inputNames = json_decode($template->input_names); // ["story_theme", "audience"]

                foreach ($inputNames as $name) {
                    $inputs[$name] = $input->input($name);
                }

                // Save the new entry
                TemplateGeneratedContent::create([
                    'user_id' => $user->id,
                    'template_id' => $template_id,
                    'prompt' => $prompt,
                    'generated_content' => $content,
                    'inputs' => $inputs,
                    'tokens_used' => $totalTokens,
                ]);

                // Log the activity
                logActivity('AI Content Creator', 'generated content from template: ' . $template->template_name);

                // Stream the response
                return response()->stream(function () use ($content, $num_tokens, $num_words, $num_characters, $completionTokens, $totalTokens) {
                    $chunks = explode("\n", $content); // Split the content into chunks
                    $parsedown = new Parsedown(); // Initialize Parsedown
                    
                    // Stream each chunk
                    foreach ($chunks as $chunk) {
                        $htmlChunk = $parsedown->text($chunk);
                        echo $htmlChunk;
                        ob_flush(); // Flush the output buffer
                        flush();     // Flush the system output buffer
                        sleep(1);    // Simulate delay between chunks (optional)
                    }

                    // Send the stats after content
                    echo json_encode([
                        'num_tokens' => $num_tokens,
                        'num_words' => $num_words,
                        'num_characters' => $num_characters,
                        'completionTokens' => $completionTokens,
                        'totalTokens' => $totalTokens,
                    ]);
                });
            }
    } // end method

    // Toggle Example
    public function toggleExample(Request $request, $id)
    {
        $example = TemplateGeneratedContent::findOrFail($id);
        $example->is_example = !$example->is_example;
        $example->save();

        return response()->json([
            'success' => true,
            'is_example' => $example->is_example
        ]);
    }

    // Get Generated Content by User
    public function getTemplateContent($id)
    {   
        $userId = auth()->id(); // Get the logged-in user ID        
        $template = Template::find($id);
        // Fetch all matching records for the given template and user
        $contents = TemplateGeneratedContent::where('template_id', $id)
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc') // Order by 'created_at' in descending order
            ->get();  
        // If no records are found, return an error response
        if ($contents->isEmpty()) {
            return response()->json(['error' => 'No content found for this template or access denied'], 404);
        }
        
        $parsedown = new Parsedown();

        // Return the list of generated content
        return response()->json([
            'template_name' => $template->template_name,
            'content_count' => $contents->count(),
            'content_list' => $contents->map(function ($content) use ($parsedown) {
                return [
                    'id' => $content->id,
                    'created_at' => $content->created_at->format('jS F y'),
                    'generated_content' => $parsedown->text($content->generated_content), // Convert to Markdown
                ];
            }),
        ]);
    }

}
