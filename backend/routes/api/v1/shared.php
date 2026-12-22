<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardSummaryController;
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

/*
| Cookie/session/CSRF for first-party Nuxt come from Sanctum statefulApi()
| (EnsureFrontendRequestsAreStateful). Do not also attach the web middleware
| group here — double StartSession/EncryptCookies breaks SPA session restore
| after browser refresh (competency/attendance pattern).
*/
Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('api.v1.auth.login');

Route::middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/auth/user', static function (Request $request): UserSessionResource {
        return new UserSessionResource($request->user());
    })->name('api.v1.auth.user');

    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->name('api.v1.auth.logout');

    Route::get('/dashboard/summary', DashboardSummaryController::class)
        ->name('api.v1.dashboard.summary');

    Route::get('/users', [UserController::class, 'index'])
        ->name('api.v1.users.index');
    Route::post('/users', [UserController::class, 'store'])
        ->name('api.v1.users.store');
    Route::get('/users/permission-targets', [UserController::class, 'permissionTargets'])
        ->name('api.v1.users.permission-targets');
    Route::get('/users/{user}', [UserController::class, 'show'])
        ->name('api.v1.users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])
        ->name('api.v1.users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
        ->name('api.v1.users.status');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->name('api.v1.users.destroy');
    Route::post('/users/{id}/restore', [UserController::class, 'restore'])
        ->name('api.v1.users.restore');
    Route::get('/users/{user}/permissions', [UserController::class, 'permissions'])
        ->name('api.v1.users.permissions.show');
    Route::put('/users/{user}/permissions', [UserController::class, 'updatePermissions'])
        ->name('api.v1.users.permissions.update');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->name('api.v1.audit-logs.index');
    Route::get('/audit-logs/events', [AuditLogController::class, 'events'])
        ->name('api.v1.audit-logs.events');
    Route::get('/audit-logs/log-names', [AuditLogController::class, 'logNames'])
        ->name('api.v1.audit-logs.log-names');
});
