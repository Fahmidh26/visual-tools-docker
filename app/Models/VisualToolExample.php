<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VisualToolExample extends Model
{
    use HasFactory;

    protected $fillable = [
        'visual_tool_id',
        'title',
        'prompt',
        'features',
        'image_uploads',
        'result_image_url',
        'is_active',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'features' => 'array',
        'image_uploads' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the visual tool that owns this example
     */
    public function visualTool()
    {
        return $this->belongsTo(VisualTool::class);
    }

    /**
     * Get the admin who created this example
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope to get only active examples
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get examples for a specific tool
     */
    public function scopeForTool($query, $toolId)
    {
        return $query->where('visual_tool_id', $toolId);
    }

    /**
     * Scope to order by sort order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at', 'desc');
    }
}
