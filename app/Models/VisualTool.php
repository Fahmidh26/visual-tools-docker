<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VisualTool extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'icon',
        'preview_image',
        'image_uploads',
        'prompt_required',
        'prompt_placeholder',
        'default_prompt',
        'features',
        'is_active',
        'sort_order',
        'show_in_gallery',
        'model',
        'model_options',
        'credits_per_generation',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'image_uploads' => 'array',
        'features' => 'array',
        'model_options' => 'array',
        'prompt_required' => 'boolean',
        'is_active' => 'boolean',
        'show_in_gallery' => 'boolean',
        'sort_order' => 'integer',
        'credits_per_generation' => 'integer',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tool) {
            if (empty($tool->slug)) {
                $tool->slug = Str::slug($tool->name);
            }
        });
    }

    /**
     * Get required image uploads
     */
    public function getRequiredImageUploads()
    {
        if (!$this->image_uploads) {
            return [];
        }

        return array_filter($this->image_uploads, function ($upload) {
            return isset($upload['required']) && $upload['required'] === true;
        });
    }

    /**
     * Get optional image uploads
     */
    public function getOptionalImageUploads()
    {
        if (!$this->image_uploads) {
            return [];
        }

        return array_filter($this->image_uploads, function ($upload) {
            return !isset($upload['required']) || $upload['required'] === false;
        });
    }

    /**
     * Scope for active tools
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for gallery tools
     */
    public function scopeGallery($query)
    {
        return $query->where('show_in_gallery', true);
    }

    /**
     * Scope by category
     */
    public function scopeCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Get feature by name
     */
    public function getFeature($name)
    {
        if (!$this->features) {
            return null;
        }

        foreach ($this->features as $feature) {
            if (isset($feature['name']) && $feature['name'] === $name) {
                return $feature;
            }
        }

        return null;
    }

    /**
     * Get all generated images created with this tool
     */
    public function generatedImages()
    {
        return $this->hasMany(GeneratedImage::class, 'tool_id');
    }

    /**
     * Get all examples for this tool
     */
    public function examples()
    {
        return $this->hasMany(VisualToolExample::class);
    }
}
