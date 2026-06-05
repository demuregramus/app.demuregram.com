<?php

use App\Http\Controllers\Api\User\AiController;
use Illuminate\Support\Facades\Route;

Route::post('onboard', [AiController::class, 'onboard']);
Route::get('settings', [AiController::class, 'getSettings']);
Route::post('settings', [AiController::class, 'updateSettings']);
Route::get('control-panel', [AiController::class, 'getControlPanel']);
Route::delete('training-data', [AiController::class, 'deleteTrainingData']);
Route::post('retrain', [AiController::class, 'retrainAvatar']);
Route::delete('generation-history/{id}', [AiController::class, 'deleteGenerationLog']);
Route::post('personalize-learn', [AiController::class, 'analyzePersonalizationStyle']);
Route::post('collaboration-requests', [AiController::class, 'requestCollaboration']);
Route::post('collaboration-requests/{id}/respond', [AiController::class, 'respondToCollaboration']);
Route::get('tag-suggestions', [AiController::class, 'getTagSuggestions']);
Route::post('tag-suggestions/{id}/confirm', [AiController::class, 'confirmTagSuggestion']);
Route::post('tag-suggestions/{id}/reject', [AiController::class, 'rejectTagSuggestion']);

// Credits, Conversion, and Job Status routes
Route::get('credits/dashboard', [AiController::class, 'getCreditsDashboard']);
Route::post('credits/convert', [AiController::class, 'convertCoinsToCredits']);
Route::get('credits/jobs/{id}/status', [AiController::class, 'getJobStatus']);

// Admin routes
Route::get('admin/logs', [AiController::class, 'adminGetLogs']);
Route::get('admin/consent', [AiController::class, 'adminAuditConsent']);
Route::post('admin/toggle-generation', [AiController::class, 'adminToggleGeneration']);
Route::delete('admin/content/{id}', [AiController::class, 'adminRemoveContent']);

// Admin Credits and AI System Settings routes
Route::get('admin/credits/usage', [AiController::class, 'adminGetUsageLogs']);
Route::post('admin/credits/adjust', [AiController::class, 'adminAdjustCredits']);
Route::get('admin/settings/ai', [AiController::class, 'adminGetAiSettings']);
Route::post('admin/settings/ai', [AiController::class, 'adminUpdateAiSettings']);
