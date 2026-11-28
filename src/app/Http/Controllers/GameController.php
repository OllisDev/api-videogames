<?php

namespace App\Http\Controllers;

use App\Http\Resources\GameResource;
use App\Models\Game;

class GameController extends Controller
{
    public function listAllGamesAPI()
    {
        $games = Game::select('id', 'title', 'slug', 'description', 'release_date', 'cover_url')
            ->get();

        return GameResource::collection($games);
    }

    public function listGameByIdAPI(Game $game)
    {
        return new GameResource($game);
    }
}
