<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserGoalController;
use App\Http\Controllers\Api\V1\UserProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/me', [AuthController::class, 'me'])->name('me');
        });
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::apiResource('users', UserController::class);
        Route::get('users/{user}/profile', [UserController::class, 'profile'])->name('users.profile.show');
        Route::get('users/{user}/goals', [UserController::class, 'goals'])->name('users.goals.index');

        Route::apiSingleton('profile', UserProfileController::class)
            ->creatable()
            ->destroyable();

        Route::apiResource('goals', UserGoalController::class);
    });
});
