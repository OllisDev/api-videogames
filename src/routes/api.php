<?php

use App\Http\Controllers\GameController;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/games', [GameController::class, 'listAllGamesAPI'])->name('gamesAPI.listAllGames');
Route::get('/games/{game}', [GameController::class, 'listGameByIdAPI'])->name('gamesAPI.listGameById');
Route::post('/games', [GameController::class, 'addGameAPI'])->name('gamesAPI.addGame');
Route::put('/games/{game}', [GameController::class, 'updateGameAPI'])->name('gamesAPI.updateGame');
Route::delete('/games/{game}', [GameController::class, 'deleteGameAPI'])->name('gamesAPI.deleteGame');

