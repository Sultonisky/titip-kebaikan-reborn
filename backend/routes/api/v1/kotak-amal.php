<?php

use App\Http\Controllers\Api\V1\KotakAmalController;
use Illuminate\Support\Facades\Route;

Route::prefix('operator')->name('api.v1.operator.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/kotak-amal', [KotakAmalController::class, 'index'])
        ->name('kotak-amal.index');
    Route::post('/kotak-amal', [KotakAmalController::class, 'store'])
        ->name('kotak-amal.store');
    Route::get('/kotak-amal/{id}', [KotakAmalController::class, 'show'])
        ->whereNumber('id')
        ->name('kotak-amal.show');
    Route::put('/kotak-amal/{id}', [KotakAmalController::class, 'update'])
        ->whereNumber('id')
        ->name('kotak-amal.update');
    Route::delete('/kotak-amal/{id}', [KotakAmalController::class, 'destroy'])
        ->whereNumber('id')
        ->name('kotak-amal.destroy');
    Route::post('/kotak-amal/{id}/restore', [KotakAmalController::class, 'restore'])
        ->whereNumber('id')
        ->name('kotak-amal.restore');
});
