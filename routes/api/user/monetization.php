<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\User\Monetization\MonetizationController;

Route::post('/posts/{id}/unlock', [MonetizationController::class, 'unlockPost']);
Route::post('/creators/{id}/subscribe', [MonetizationController::class, 'subscribe']);
Route::post('/creators/{id}/tip', [MonetizationController::class, 'tip']);

Route::get('/tier-status', [MonetizationController::class, 'getTierStatus']);
Route::post('/simulate-tiers', [MonetizationController::class, 'simulateTiers']);

Route::get('/video-ads/serve', [App\Http\Controllers\Api\User\Monetization\VideoAdController::class, 'serveAd']);
Route::post('/video-ads/view', [App\Http\Controllers\Api\User\Monetization\VideoAdController::class, 'recordView']);

Route::get('/creator/analytics', [App\Http\Controllers\Api\User\Creator\CreatorDashboardController::class, 'getAnalytics']);
Route::post('/creator/simulate', [App\Http\Controllers\Api\User\Creator\CreatorDashboardController::class, 'simulate']);

