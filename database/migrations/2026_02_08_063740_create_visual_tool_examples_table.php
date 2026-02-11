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
        Schema::create('visual_tool_examples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visual_tool_id')->constrained('visual_tools')->onDelete('cascade');
            $table->string('title');
            $table->text('prompt')->nullable();
            $table->json('features')->nullable(); // Store all feature values
            $table->json('image_uploads')->nullable(); // Store uploaded image references if any
            $table->string('result_image_url'); // The generated image to show as example
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->unsignedBigInteger('created_by')->nullable(); // Admin who created this example
            $table->timestamps();

            $table->index(['visual_tool_id', 'is_active']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visual_tool_examples');
    }
};
