<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function listAllGamesAPI()
    {
        $games = Game::select('id', 'title', 'slug', 'description', 'release_date', 'cover_url')
            ->get();

        $response = response()->json([
            'success' => true,
            'data' => $games,
            'message' => 'Juegos encontrados.'
        ], 200);
        return $response;
    }

    public function listGameByIdAPI(Game $game)
    {
        $response = response()->json([
            'success' => true,
            'data' => $game,
            'message' => 'Se ha encontrado el juego.'
        ]);
        return $response;
    }
}
