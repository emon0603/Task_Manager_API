<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\TaskController;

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





Route::middleware('auth:sanctum')->group(function () {
    Route::post('/task/store', [TaskController::class, 'store']);
    Route::get('/task/list', [TaskController::class, 'list']);
    Route::post('/task/update-status', [TaskController::class, 'updateStatus']);
    Route::post('/task/delete', [TaskController::class, 'delete']);



    
});




});