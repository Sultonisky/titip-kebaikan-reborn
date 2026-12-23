<?php

use App\Http\Controllers\Api\V1\SponsorshipController;
use Illuminate\Support\Facades\Route;

Route::prefix('operator')->name('api.v1.operator.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/sponsorships', [SponsorshipController::class, 'index'])
        ->name('sponsorships.index');
    Route::post('/sponsorships', [SponsorshipController::class, 'store'])
        ->name('sponsorships.store');
    Route::get('/sponsorships/{id}', [SponsorshipController::class, 'show'])
        ->whereNumber('id')
        ->name('sponsorships.show');
    Route::put('/sponsorships/{id}', [SponsorshipController::class, 'update'])
        ->whereNumber('id')
        ->name('sponsorships.update');
    Route::patch('/sponsorships/{id}/status', [SponsorshipController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('sponsorships.status');
});
