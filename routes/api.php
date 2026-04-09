<?php declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\MeController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum'])->group(function (): void {
    Route::post('/select-branch', [BranchController::class, 'selectBranch']);

    Route::middleware(['branch'])->group(function (): void {
        Route::get('/me', [MeController::class, 'show']);
    });
});