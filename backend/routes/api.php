<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    require __DIR__.'/api/v1/shared.php';
    require __DIR__.'/api/v1/campaigns.php';
    require __DIR__.'/api/v1/donations.php';
    require __DIR__.'/api/v1/galleries.php';
    require __DIR__.'/api/v1/kotak-amal.php';
    require __DIR__.'/api/v1/sponsorships.php';
    require __DIR__.'/api/v1/lpya.php';
});
