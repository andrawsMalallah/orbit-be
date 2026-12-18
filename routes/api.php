<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CvController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\SiteSettingController as AdminSiteSettingController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SiteSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);
Route::get('/pages', [PageController::class, 'index']);
Route::get('/pages/{slug}', [PageController::class, 'show']);
Route::get('/site-settings', [SiteSettingController::class, 'index']);
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact');

Route::prefix('admin')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:password-reset');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);

        Route::apiResource('projects', AdminProjectController::class)->except(['show']);

        Route::apiResource('pages', AdminPageController::class)->only(['index', 'update']);
        Route::get('/site-settings', [AdminSiteSettingController::class, 'index']);
        Route::put('/site-settings', [AdminSiteSettingController::class, 'update']);

        Route::get('/messages', [AdminMessageController::class, 'index']);
        Route::get('/messages/unread-count', [AdminMessageController::class, 'unreadCount']);
        Route::patch('/messages/{message}', [AdminMessageController::class, 'update']);
        Route::delete('/messages/{message}', [AdminMessageController::class, 'destroy']);

        Route::post('/cv', [CvController::class, 'store']);
        Route::delete('/cv', [CvController::class, 'destroy']);
    });
});
