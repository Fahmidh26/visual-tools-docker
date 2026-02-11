<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImageModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'image_provider_id',
        'name',
        'model_identifier',
        'description',
        'is_active',
        'is_default',
        'sort_order',
        'credits_per_image',
        'pricing_matrix',
        'available_resolutions',
        'available_styles',
        'available_qualities',
        'additional_parameters',
        'available_output_formats',
        'default_resolution',
        'default_style',
        'default_quality',
        'default_output_format',
        'supports_negative_prompt',
        'supports_image_to_image',
        'supports_inpainting',
        'supports_outpainting',
        'max_images_per_request',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'supports_negative_prompt' => 'boolean',
        'supports_image_to_image' => 'boolean',
        'supports_inpainting' => 'boolean',
        'supports_outpainting' => 'boolean',
        'available_resolutions' => 'array',
        'available_styles' => 'array',
        'available_qualities' => 'array',
        'available_output_formats' => 'array',
        'additional_parameters' => 'array',
        'pricing_matrix' => 'array',
    ];

    /**
     * Get the provider that owns this model
     */
    public function provider()
    {
        return $this->belongsTo(ImageProvider::class, 'image_provider_id');
    }

    /**
     * Scope to get active models
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Scope to get the default model
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true)->where('is_active', true);
    }

    /**
     * Set this model as the default model
     * Automatically unsets any other model that was previously set as default
     */
    public function setAsDefault()
    {
        // Unset all other defaults
        static::where('is_default', true)->update(['is_default' => false]);

        // Set this model as default
        $this->is_default = true;
        $this->save();

        return $this;
    }

    /**
     * Unset this model as default
     */
    public function unsetAsDefault()
    {
        $this->is_default = false;
        $this->save();

        return $this;
    }

    /**
     * Get full model display name with provider
     */
    public function getFullNameAttribute()
    {
        return "{$this->provider->name} - {$this->name}";
    }

    /**
     * Calculate credits for generating N images with dynamic pricing
     * 
     * @param int $numberOfImages Number of images to generate
     * @param string|null $quality Quality level (low, medium, high, standard, hd)
     * @param string|null $resolution Resolution (e.g., 1024x1024, 1024x1536)
     * @return int Total credits required
     */
    public function calculateCredits($numberOfImages = 1, $quality = null, $resolution = null)
    {
        // Validate inputs
        $numberOfImages = max(1, (int) $numberOfImages);

        // If pricing_matrix exists (OpenAI models), use it for accurate pricing
        if (!empty($this->pricing_matrix) && is_array($this->pricing_matrix)) {
            $creditsPerImage = $this->getCreditsFromPricingMatrix($quality, $resolution);
            return (int) ceil($creditsPerImage * $numberOfImages);
        }

        // Fallback: Simple fixed pricing (for Gemini, Grok, SD - they use fixed credits_per_image)
        // These providers don't vary pricing by quality/resolution
        return (int) ceil($this->credits_per_image * $numberOfImages);
    }

    /**
     * Get credits from pricing matrix based on quality and resolution
     * 
     * @param string|null $quality Quality level (low, medium, high, standard, hd)
     * @param string|null $resolution Resolution (e.g., 1024x1024, 1024x1536)
     * @return int Credits required per image
     */
    private function getCreditsFromPricingMatrix($quality = null, $resolution = null)
    {
        $pricingMatrix = $this->pricing_matrix;

        if (empty($pricingMatrix) || !is_array($pricingMatrix)) {
            return $this->credits_per_image;
        }

        // Use defaults if not provided
        $quality = $quality ?? $this->default_quality ?? 'standard';
        $resolution = $resolution ?? $this->default_resolution;

        // Try to find exact match: quality->resolution
        if (isset($pricingMatrix[$quality][$resolution]) && is_numeric($pricingMatrix[$quality][$resolution])) {
            return (int) $pricingMatrix[$quality][$resolution];
        }

        // Try to find quality-only match (flat structure)
        if (isset($pricingMatrix[$quality]) && is_numeric($pricingMatrix[$quality])) {
            return (int) $pricingMatrix[$quality];
        }

        // Try to find resolution-only match (flat structure)
        if (isset($pricingMatrix[$resolution]) && is_numeric($pricingMatrix[$resolution])) {
            return (int) $pricingMatrix[$resolution];
        }

        // Fallback to base credits_per_image
        return $this->credits_per_image;
    }

    /**
     * Get default parameters for this model
     */
    public function getDefaultParameters()
    {
        return [
            'resolution' => $this->default_resolution,
            'style' => $this->default_style,
            'quality' => $this->default_quality,
        ];
    }
}
