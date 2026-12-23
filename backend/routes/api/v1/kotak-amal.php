<?php

use App\Http\Controllers\Api\V1\KotakAmalController;
use Illuminate\Support\Facades\Route;

Route::get('/kotak-amal', [KotakAmalController::class, 'publicIndex'])
    ->name('api.v1.kotak-amal.index');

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
    Route::patch('/kotak-amal/{id}/status', [KotakAmalController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('kotak-amal.status');
});
