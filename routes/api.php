<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\GenerationController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\ModelController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth.admin')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/overview', OverviewController::class);
    Route::get('/models', ModelController::class);
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::patch('/users/{user}', [UserController::class, 'update']);
    Route::get('/generations', [GenerationController::class, 'index']);
    Route::get('/generations/{generation}', [GenerationController::class, 'show']);
    Route::get('/admins', [AdminController::class, 'index']);
    Route::post('/admins', [AdminController::class, 'store']);
    Route::get('/admins/{admin}', [AdminController::class, 'show']);
    Route::patch('/admins/{admin}', [AdminController::class, 'update']);
    Route::delete('/admins/{admin}', [AdminController::class, 'destroy']);
    Route::get('/journal', [JournalController::class, 'index']);
    Route::get('/content/templates', [ContentController::class, 'templates']);
    Route::post('/content/templates', [ContentController::class, 'storeTemplate']);
    Route::get('/content/templates/{template}', [ContentController::class, 'showTemplate']);
    Route::patch('/content/templates/{template}', [ContentController::class, 'updateTemplate']);
    Route::delete('/content/templates/{template}', [ContentController::class, 'destroyTemplate']);
    Route::get('/content/stories', [ContentController::class, 'stories']);
    Route::post('/content/stories', [ContentController::class, 'storeStory']);
    Route::get('/content/stories/{story}', [ContentController::class, 'showStory']);
    Route::patch('/content/stories/{story}', [ContentController::class, 'updateStory']);
    Route::delete('/content/stories/{story}', [ContentController::class, 'destroyStory']);
    Route::get('/content/characters', [ContentController::class, 'characters']);
    Route::post('/content/characters', [ContentController::class, 'storeCharacter']);
    Route::get('/content/characters/{character}', [ContentController::class, 'showCharacter']);
    Route::patch('/content/characters/{character}', [ContentController::class, 'updateCharacter']);
    Route::delete('/content/characters/{character}', [ContentController::class, 'destroyCharacter']);
});
