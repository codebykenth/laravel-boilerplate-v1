<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Routes with auth:sanctum middleware require authentication

/**
 * Auth Routes
 */
// Login
Route::post('/login', [AuthController::class, 'login']);
// Logout
Route::middleware(['auth:sanctum'])->post('/logout', [AuthController::class, 'logout']);
Route::get('/auth/{provider}', [AuthController::class, 'redirectToProvider']);
Route::get('/auth/{provider}/callback', [AuthController::class, 'handleProviderCallback']);
// Send email verification
Route::middleware(['throttle:1,1'])->post('/email/verification-notification', [AuthController::class, 'sendEmailVerification']);
// Verify email verification
Route::middleware(['signed'])->get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
// Send password reset link on email
Route::middleware(['throttle:1,1'])->post('/password/email', [AuthController::class, 'sendPasswordResetLink']);
// Reset password
Route::post('/password/reset', [AuthController::class, 'resetPassword']);
// View for reset password form
Route::get('/password/reset', function () {
    return view('password-reset');
})->name('password.reset');

/**
 * User Routes
 */
Route::apiResource('users', UserController::class)->middleware(['throttle:api']);
Route::post('/users/profile-picture', [UserController::class, 'updateProfilePicture'])->middleware(['auth:sanctum']);

/**
 * Test Router (For file uploads)
 */
Route::apiResource('tests', TestController::class)->except(['update'])->middleware(['auth:sanctum']);

Route::post('/tests/{id}/test-images', [TestController::class, 'update'])->middleware(['auth:sanctum']);