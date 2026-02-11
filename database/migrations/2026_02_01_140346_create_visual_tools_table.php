<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visual_tools', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tool name (e.g., "Dream Weaver", "Chroma Pulse")
            $table->string('slug')->unique(); // URL-friendly identifier
            $table->text('description')->nullable(); // Tool description
            $table->string('category')->default('generative'); // generative, enhancement, restoration
            $table->string('icon')->nullable(); // Material icon name
            $table->string('preview_image')->nullable(); // Preview image URL
            
            // Image uploads configuration
            $table->json('image_uploads')->nullable(); // Array of image upload configs
            // Example: [{"name": "primary_image", "label": "Primary Image", "required": true, "max_size": 5242880}, ...]
            
            // Prompt configuration
            $table->boolean('prompt_required')->default(true);
            $table->text('prompt_placeholder')->nullable();
            $table->text('default_prompt')->nullable();
            
            // Additional features configuration
            $table->json('features')->nullable(); // Array of optional features
            // Example: [{"name": "aspect_ratio", "type": "select", "options": ["16:9", "4:5", "1:1"], "default": "16:9"}, ...]
            
            // Display settings
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->boolean('show_in_gallery')->default(true);
            
            // Generation settings
            $table->string('model')->nullable(); // Default model to use
            $table->json('model_options')->nullable(); // Available models for this tool
            $table->integer('credits_per_generation')->default(2);
            
            // Metadata
            $table->text('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visual_tools');
    }
};
