<?php

namespace App\Http\Controllers\Backend\AI;

use App\Http\Controllers\Controller;
use App\Models\VisualTool;
use App\Models\ImageModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminVisualToolsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tools = VisualTool::orderBy('sort_order')->orderBy('name')->get();
        return view('backend.ai.visual-tools.index', compact('tools'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get Nano Banana image models (Gemini image models)
        $nanoBananaModels = ImageModel::where('is_active', true)
            ->whereIn('model_identifier', ['gemini-2.5-flash-image', 'gemini-3-pro-image-preview'])
            ->orderBy('sort_order')
            ->get();
        
        return view('backend.ai.visual-tools.create', compact('nanoBananaModels'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:visual_tools,slug',
            'description' => 'nullable|string',
            'category' => 'required|in:generative,enhancement,restoration',
            'icon' => 'nullable|string|max:255',
            'preview_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'prompt_required' => 'boolean',
            'prompt_placeholder' => 'nullable|string',
            'default_prompt' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
            'show_in_gallery' => 'boolean',
            'model' => 'nullable|string|max:255',
            'credits_per_generation' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
        ]);

        // Handle preview image upload
        if ($request->hasFile('preview_image')) {
            $validated['preview_image'] = $request->file('preview_image')->store('visual-tools', 'public');
        }

        // Process image uploads configuration
        $imageUploads = [];
        if ($request->has('image_upload_names')) {
            $names = $request->input('image_upload_names', []);
            $labels = $request->input('image_upload_labels', []);
            $required = $request->input('image_upload_required', []);
            $maxSizes = $request->input('image_upload_max_sizes', []);

            foreach ($names as $index => $name) {
                if (!empty($name)) {
                    $imageUploads[] = [
                        'name' => $name,
                        'label' => $labels[$index] ?? ucfirst(str_replace('_', ' ', $name)),
                        'required' => isset($required[$index]) && $required[$index] === '1',
                        'max_size' => isset($maxSizes[$index]) ? (int)$maxSizes[$index] : 5242880, // 5MB default
                    ];
                }
            }
        }
        $validated['image_uploads'] = !empty($imageUploads) ? $imageUploads : null;

        // Process features configuration
        $features = [];
        if ($request->has('feature_names')) {
            $featureNames = $request->input('feature_names', []);
            $featureTypes = $request->input('feature_types', []);
            $featureOptions = $request->input('feature_options', []);
            $featureDefaults = $request->input('feature_defaults', []);
            $featureLabels = $request->input('feature_labels', []);

            foreach ($featureNames as $index => $name) {
                if (!empty($name)) {
                    $feature = [
                        'name' => $name,
                        'type' => $featureTypes[$index] ?? 'text',
                        'label' => $featureLabels[$index] ?? ucfirst(str_replace('_', ' ', $name)),
                    ];

                    if ($feature['type'] === 'select' && !empty($featureOptions[$index])) {
                        $feature['options'] = array_filter(explode(',', $featureOptions[$index]));
                    }

                    if (!empty($featureDefaults[$index])) {
                        $feature['default'] = $featureDefaults[$index];
                    }

                    $features[] = $feature;
                }
            }
        }
        $validated['features'] = !empty($features) ? $features : null;

        // Process model options
        if ($request->has('model_options')) {
            $validated['model_options'] = array_filter(explode(',', $request->input('model_options')));
        }

        // Generate slug if not provided
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
        }

        VisualTool::create($validated);

        return redirect()->route('admin.visual-tools.index')
            ->with('success', 'Visual tool created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $tool = VisualTool::findOrFail($id);
        return view('backend.ai.visual-tools.show', compact('tool'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $tool = VisualTool::findOrFail($id);
        
        // Get Nano Banana image models (Gemini image models)
        $nanoBananaModels = ImageModel::where('is_active', true)
            ->whereIn('model_identifier', ['gemini-2.5-flash-image', 'gemini-3-pro-image-preview'])
            ->orderBy('sort_order')
            ->get();
        
        return view('backend.ai.visual-tools.edit', compact('tool', 'nanoBananaModels'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $tool = VisualTool::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:visual_tools,slug,' . $id,
            'description' => 'nullable|string',
            'category' => 'required|in:generative,enhancement,restoration',
            'icon' => 'nullable|string|max:255',
            'preview_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'prompt_required' => 'boolean',
            'prompt_placeholder' => 'nullable|string',
            'default_prompt' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
            'show_in_gallery' => 'boolean',
            'model' => 'nullable|string|max:255',
            'credits_per_generation' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
        ]);

        // Handle preview image upload
        if ($request->hasFile('preview_image')) {
            // Delete old image
            if ($tool->preview_image) {
                Storage::disk('public')->delete($tool->preview_image);
            }
            $validated['preview_image'] = $request->file('preview_image')->store('visual-tools', 'public');
        }

        // Process image uploads configuration (same as store)
        $imageUploads = [];
        if ($request->has('image_upload_names')) {
            $names = $request->input('image_upload_names', []);
            $labels = $request->input('image_upload_labels', []);
            $required = $request->input('image_upload_required', []);
            $maxSizes = $request->input('image_upload_max_sizes', []);

            foreach ($names as $index => $name) {
                if (!empty($name)) {
                    $imageUploads[] = [
                        'name' => $name,
                        'label' => $labels[$index] ?? ucfirst(str_replace('_', ' ', $name)),
                        'required' => isset($required[$index]) && $required[$index] === '1',
                        'max_size' => isset($maxSizes[$index]) ? (int)$maxSizes[$index] : 5242880,
                    ];
                }
            }
        }
        $validated['image_uploads'] = !empty($imageUploads) ? $imageUploads : null;

        // Process features configuration (same as store)
        $features = [];
        if ($request->has('feature_names')) {
            $featureNames = $request->input('feature_names', []);
            $featureTypes = $request->input('feature_types', []);
            $featureOptions = $request->input('feature_options', []);
            $featureDefaults = $request->input('feature_defaults', []);
            $featureLabels = $request->input('feature_labels', []);

            foreach ($featureNames as $index => $name) {
                if (!empty($name)) {
                    $feature = [
                        'name' => $name,
                        'type' => $featureTypes[$index] ?? 'text',
                        'label' => $featureLabels[$index] ?? ucfirst(str_replace('_', ' ', $name)),
                    ];

                    if ($feature['type'] === 'select' && !empty($featureOptions[$index])) {
                        $feature['options'] = array_filter(explode(',', $featureOptions[$index]));
                    }

                    if (!empty($featureDefaults[$index])) {
                        $feature['default'] = $featureDefaults[$index];
                    }

                    $features[] = $feature;
                }
            }
        }
        $validated['features'] = !empty($features) ? $features : null;

        // Process model options
        if ($request->has('model_options')) {
            $validated['model_options'] = array_filter(explode(',', $request->input('model_options')));
        }

        $tool->update($validated);

        return redirect()->route('admin.visual-tools.index')
            ->with('success', 'Visual tool updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $tool = VisualTool::findOrFail($id);

        // Delete preview image
        if ($tool->preview_image) {
            Storage::disk('public')->delete($tool->preview_image);
        }

        $tool->delete();

        return redirect()->route('admin.visual-tools.index')
            ->with('success', 'Visual tool deleted successfully.');
    }
}
