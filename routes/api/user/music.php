<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\User\Music\MusicController;

Route::get('/songs', [MusicController::class, 'getSongs']);
Route::get('/songs/{id}', [MusicController::class, 'getSong']);
