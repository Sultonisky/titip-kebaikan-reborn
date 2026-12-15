<?php

use App\Http\Controllers\Api\V1\DonationController;
use Illuminate\Support\Facades\Route;

Route::prefix('operator')->name('api.v1.operator.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/donations', [DonationController::class, 'index'])
        ->name('donations.index');
    Route::get('/donations/export', [DonationController::class, 'exportDonations'])
        ->name('donations.export');
    Route::get('/donations/{donation}', [DonationController::class, 'show'])
        ->name('donations.show');
    Route::get('/donations/{donation}/export', [DonationController::class, 'exportDonation'])
        ->name('donations.export.single');

    Route::get('/donors', [DonationController::class, 'indexDonors'])
        ->name('donors.index');
    Route::get('/donors/export', [DonationController::class, 'exportDonors'])
        ->name('donors.export');
    Route::get('/donors/{donor}', [DonationController::class, 'showDonor'])
        ->name('donors.show');
    Route::get('/donors/{donor}/export', [DonationController::class, 'exportDonor'])
        ->name('donors.export.single');
});
