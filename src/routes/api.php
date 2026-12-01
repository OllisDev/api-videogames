<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\PlatformController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/auth/register', [AuthController::class, 'registerAPI'])->name('authAPI.register');
Route::post('/auth/login', [AuthController::class, 'loginAPI'])->name('authAPI.login');

Route::get('/games', [GameController::class, 'listAllGamesAPI'])->name('gamesAPI.listAllGames');
Route::get('/games/{game}', [GameController::class, 'listGameByIdAPI'])->name('gamesAPI.listGameById');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/games', [GameController::class, 'addGameAPI'])->name('gamesAPI.addGame');
    Route::put('/games/{game}', [GameController::class, 'updateGameAPI'])->name('gamesAPI.updateGame');
    Route::delete('/games/{game}', [GameController::class, 'deleteGameAPI'])->name('gamesAPI.deleteGame');

    Route::post('/auth/logout', [AuthController::class, 'logoutAPI'])->name('authAPI.logout');
});

Route::get('/genres', [GenreController::class, 'listAllGenresAPI'])->name('genresAPI.listAllGenres');

Route::get('/platforms', [PlatformController::class, 'listAllPlatformsAPI'])->name('platformsAPI.listAllPlatforms');



