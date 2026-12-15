<?php

use App\Http\Controllers\Api\V1\CampaignController;
use Illuminate\Support\Facades\Route;

Route::prefix('operator')->name('api.v1.operator.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/campaign-categories', [CampaignController::class, 'categories'])
        ->name('campaign-categories.index');

    Route::get('/campaigns', [CampaignController::class, 'index'])
        ->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])
        ->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])
        ->name('campaigns.show');
    Route::get('/campaigns/{campaign}/ledger', [CampaignController::class, 'ledger'])
        ->name('campaigns.ledger.index');
    Route::post('/campaigns/{campaign}/ledger', [CampaignController::class, 'storeLedgerEntry'])
        ->name('campaigns.ledger.store');
    Route::post('/campaigns/{campaign}/ledger/{entry}/reverse', [CampaignController::class, 'reverseLedgerEntry'])
        ->name('campaigns.ledger.reverse');
    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])
        ->name('campaigns.update');
    Route::patch('/campaigns/{campaign}/status', [CampaignController::class, 'updateStatus'])
        ->name('campaigns.status');
    Route::patch('/campaigns/{campaign}/featured', [CampaignController::class, 'updateFeatured'])
        ->name('campaigns.featured');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])
        ->name('campaigns.destroy');
    Route::post('/campaigns/{id}/restore', [CampaignController::class, 'restore'])
        ->whereNumber('id')
        ->name('campaigns.restore');
    Route::post('/campaigns/{campaign}/reactivate', [CampaignController::class, 'reactivate'])
        ->name('campaigns.reactivate');
});
