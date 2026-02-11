<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\AI\VisualToolsController;
use App\Http\Controllers\Backend\AI\AdminVisualToolsController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| Web Routes - Visual Tools Application
|--------------------------------------------------------------------------
*/

// Redirect root to visual tools
Route::get('/', function () {
    if (auth()->check()) {
        return redirect('/nano-visual-tools');
    }
    return redirect('/login');
});

// Dashboard (from Breeze)
Route::get('/dashboard', function () {
    return redirect('/nano-visual-tools');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile routes (from Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => 'Visual Tools Studio',
        'timestamp' => now()->toISOString()
    ]);
});

// Visual Tools Frontend Routes (Requires Authentication)
Route::middleware(['auth'])->group(function () {

    // Main Visual Tools Interface
    Route::get('/nano-visual-tools', [VisualToolsController::class, 'index'])
        ->name('nano.visual.tools');

    // Generate new image
    Route::post('/nano-visual-tools/run', [VisualToolsController::class, 'run'])
        ->name('nano.visual.tools.run');

    // Regenerate variations of existing image
    Route::post('/nano-visual-tools/regenerate', [VisualToolsController::class, 'regenerate'])
        ->name('nano.visual.tools.regenerate');

    // Get paginated images for a tool
    Route::get('/nano-visual-tools/images', [VisualToolsController::class, 'images'])
        ->name('nano.visual.tools.images');

    // Visual Tools Examples Management
    Route::post('/nano-visual-tools/save-example', [VisualToolsController::class, 'saveExample'])
        ->name('nano.visual.tools.save-example');

    Route::get('/nano-visual-tools/{toolId}/examples', [VisualToolsController::class, 'getExamples'])
        ->name('nano.visual.tools.get-examples');

    Route::get('/nano-visual-tools/example/{id}', [VisualToolsController::class, 'loadExample'])
        ->name('nano.visual.tools.load-example');

    // Tool Field Rephrase
    Route::post('/tools/rephrase', [VisualToolsController::class, 'rephrase'])
        ->name('tools.rephrase');
});

// Admin Routes (Requires Admin Role)
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {

    Route::prefix('visual-tools')->name('admin.visual-tools.')->group(function () {

        // List all visual tools
        Route::get('/', [AdminVisualToolsController::class, 'index'])
            ->name('index');

        // Create new tool form
        Route::get('/create', [AdminVisualToolsController::class, 'create'])
            ->name('create');

        // Store new tool
        Route::post('/', [AdminVisualToolsController::class, 'store'])
            ->name('store');

        // Show tool details
        Route::get('/{id}', [AdminVisualToolsController::class, 'show'])
            ->name('show');

        // Edit tool form
        Route::get('/{id}/edit', [AdminVisualToolsController::class, 'edit'])
            ->name('edit');

        // Update tool
        Route::put('/{id}', [AdminVisualToolsController::class, 'update'])
            ->name('update');

        // Delete tool
        Route::delete('/{id}', [AdminVisualToolsController::class, 'destroy'])
            ->name('destroy');
    });
});

// Authentication routes (provided by Breeze)
require __DIR__.'/auth.php';
