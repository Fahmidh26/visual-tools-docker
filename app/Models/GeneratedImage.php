<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedImage extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'generation_data' => 'array',
    ];

    protected $appends = ['image_url'];

    /**
     * Get the full Azure URL for the image
     */
    public function getImageUrlAttribute(): string
    {
        return config('filesystems.disks.azure.url')
            . config('filesystems.disks.azure.container') . '/' . $this->image;
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get the visual tool this image was generated with
     */
    public function visualTool()
    {
        return $this->belongsTo(VisualTool::class, 'tool_id');
    }

    /**
     * Get the Nano Banana conversation this image belongs to (if conversational)
     */
    public function nanoBananaConversation()
    {
        return $this->belongsTo(NanoBananaConversation::class, 'conversation_id', 'conversation_id');
    }

    /**
     * Get the specific turn in the conversation (if conversational)
     */
    public function conversationTurn()
    {
        return $this->hasOne(NanoBananaConversationTurn::class, 'generated_image_id');
    }

    /**
     * Scope: Only conversational images (Nano Banana)
     */
    public function scopeConversational($query)
    {
        return $query->where('is_conversational', true);
    }

    /**
     * Scope: Non-conversational images (regular image generation)
     */
    public function scopeStandalone($query)
    {
        return $query->where('is_conversational', false)->orWhereNull('is_conversational');
    }

    /**
     * Check if this image is part of a Nano Banana conversation
     */
    public function isPartOfConversation(): bool
    {
        return !empty($this->conversation_id) && $this->is_conversational === true;
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'image_likes')->withTimestamps();
    }

    public function favorites()
    {
        return $this->belongsToMany(User::class, 'image_favorites')->withTimestamps();
    }


}
