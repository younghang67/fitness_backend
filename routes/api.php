<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserGoalController;
use App\Http\Controllers\Api\V1\UserProfileController;
use App\Http\Controllers\Api\V1\WeightTrainingSetController;
use App\Http\Controllers\PlanGeneratorController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware(['auth:sanctum', EnsureUserIsActive::class]);

Route::post('/plans/generate', [PlanGeneratorController::class, 'store'])
    ->middleware(['auth:sanctum', EnsureUserIsActive::class])
    ->name('plans.generate');

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

        Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('/me', [AuthController::class, 'me'])->name('me');
        });
    });

    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function (): void {
        Route::get('users/autocomplete', [UserController::class, 'autocomplete'])->name('users.autocomplete');
        Route::apiResource('users', UserController::class);
        Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        Route::get('users/{user}/profile', [UserController::class, 'profile'])->name('users.profile.show');
        Route::get('users/{user}/goals', [UserController::class, 'goals'])->name('users.goals.index');
        Route::get('users/{user}/weight-training-sets', [UserController::class, 'weightTrainingSets'])->name('users.weight-training-sets.index');

        Route::apiSingleton('profile', UserProfileController::class)
            ->creatable()
            ->destroyable();

        Route::apiResource('goals', UserGoalController::class);
        Route::apiResource('weight-training-sets', WeightTrainingSetController::class);
        Route::post('plans/generate', [PlanGeneratorController::class, 'store'])->name('plans.generate');
    });
});
