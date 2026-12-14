<?php

use App\Http\Resources\Auth\UserSessionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', static function (): JsonResponse {
    return response()->json([
        'ok' => true,
        'service' => 'titip-kebaikan-api',
        'version' => 'v1',
    ]);
})->name('api.v1.health');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/auth/user', static function (Request $request): UserSessionResource {
        return new UserSessionResource($request->user());
    })->name('api.v1.auth.user');
});
