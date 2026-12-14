<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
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

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware(['web', 'throttle:login'])
    ->name('api.v1.auth.login');

Route::middleware(['web', 'auth:sanctum'])->group(function (): void {
    Route::get('/auth/user', static function (Request $request): UserSessionResource {
        return new UserSessionResource($request->user());
    })->name('api.v1.auth.user');

    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->name('api.v1.auth.logout');

    Route::get('/users', [UserController::class, 'index'])
        ->name('api.v1.users.index');
    Route::post('/users', [UserController::class, 'store'])
        ->name('api.v1.users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])
        ->name('api.v1.users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->name('api.v1.users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->name('api.v1.users.destroy');
    Route::post('/users/{id}/restore', [UserController::class, 'restore'])
        ->name('api.v1.users.restore');
    Route::get('/users/{user}/permissions', [UserController::class, 'permissions'])
        ->name('api.v1.users.permissions.show');
    Route::put('/users/{user}/permissions', [UserController::class, 'updatePermissions'])
        ->name('api.v1.users.permissions.update');
});
