<?php

use App\Http\Controllers\Api\V1\LpyaController;
use Illuminate\Support\Facades\Route;

Route::prefix('operator/lpya')->name('api.v1.operator.lpya.')->middleware(['auth:sanctum', 'user.active'])->group(function (): void {
    Route::get('/students', [LpyaController::class, 'students'])
        ->name('students.index');
    Route::get('/students/{student}', [LpyaController::class, 'student'])
        ->name('students.show');
    Route::put('/students/{student}', [LpyaController::class, 'updateStudent'])
        ->name('students.update');
    Route::patch('/students/{student}/status', [LpyaController::class, 'updateStudentStatus'])
        ->name('students.status');
    Route::get('/saw', [LpyaController::class, 'saw'])
        ->name('saw.index');
    Route::post('/saw/manual', [LpyaController::class, 'manual'])
        ->name('saw.manual');
    Route::post('/saw/recalculate', [LpyaController::class, 'recalculate'])
        ->name('saw.recalculate');
});
