<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;

Route::prefix('v1')->group(function () {

  // Step 1: Request verification code
    Route::post('/register/request-code', [AuthController::class, 'requestRegistrationCode']);

    // Step 2: Verify code
    Route::post('/register/verify-code', [AuthController::class, 'verifyRegistrationCode']);

    // Step 3: Complete registration
    Route::post('/register/complete', [AuthController::class, 'completeRegistration']);

Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});



//todo: Forget Password

Route::post('password/request-code', [PasswordResetController::class, 'requestCode']);
Route::post('password/verify-code', [PasswordResetController::class, 'verifyCode']);
Route::post('password/reset', [PasswordResetController::class, 'reset']);





});