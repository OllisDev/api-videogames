<?php

namespace App\Http\Controllers;

use App\Http\Resources\GameResource;
use App\Models\Game;

class GameController extends Controller
{
    public function listAllGamesAPI()
    {
        $games = Game::all();

        return GameResource::collection($games);
    }

    public function listGameByIdAPI(Game $game)
    {
        return new GameResource($game);
    }
}
