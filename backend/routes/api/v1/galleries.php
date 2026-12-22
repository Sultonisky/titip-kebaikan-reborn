<?php

use App\Http\Controllers\Api\V1\GalleryController;
use App\Http\Controllers\Api\V1\PublicGalleryController;
use Illuminate\Support\Facades\Route;

Route::get('/galleries/categories', [PublicGalleryController::class, 'categories'])
    ->name('api.v1.galleries.categories');
Route::get('/galleries', [PublicGalleryController::class, 'index'])
    ->name('api.v1.galleries.index');
Route::get('/galleries/{slug}', [PublicGalleryController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('api.v1.galleries.show');

Route::prefix('operator')->name('api.v1.operator.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/gallery-categories', [GalleryController::class, 'categories'])
        ->name('gallery-categories.index');

    Route::get('/galleries', [GalleryController::class, 'index'])
        ->name('galleries.index');
    Route::post('/galleries', [GalleryController::class, 'store'])
        ->name('galleries.store');
    Route::get('/galleries/{gallery}', [GalleryController::class, 'show'])
        ->name('galleries.show');
    Route::put('/galleries/{gallery}', [GalleryController::class, 'update'])
        ->name('galleries.update');
    Route::delete('/galleries/{gallery}/items/{item}', [GalleryController::class, 'destroyItem'])
        ->scopeBindings()
        ->name('galleries.items.destroy');
    Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy'])
        ->name('galleries.destroy');
    Route::post('/galleries/{id}/restore', [GalleryController::class, 'restore'])
        ->whereNumber('id')
        ->name('galleries.restore');
});
