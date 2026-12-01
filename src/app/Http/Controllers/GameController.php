<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListGamesRequest;
use App\Http\Requests\StoreGameRequest;
use App\Http\Requests\UpdateGameRequest;
use App\Http\Resources\GameResource;
use App\Models\Game;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class GameController extends Controller
{
    public function listAllGamesAPI(ListGamesRequest $request)
    {
        $games = Game::with('genres', 'platforms')
            ->when($request->query('genre'), function ($query, $genre) {
                $query->whereRelation('genres', 'id', $genre);
            })
            ->when($request->query('platform'), function ($query, $platform) {
                $query->whereRelation('platforms', 'id', $platform);
            })
            ->when($request->query('search'), function ($query, $search) {
                $query->where('title', 'like', '%' . $search . '%');
            })
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return GameResource::collection($games);
    }

    public function listGameByIdAPI(Game $game)
    {
        return new GameResource($game->load('genres', 'platforms'));
    }

    public function addGameAPI(StoreGameRequest $request)
    {
        $data = $request->validated();

        $slug = Str::slug($data['title']);

        $data['slug'] = $slug;

        $game = $request->user()->games()->create($data);

        $game->genres()->attach($data['genre_ids']);

        $game->platforms()->attach($data['platform_ids']);

        return new GameResource($game->load('genres', 'platforms'));
    }

    public function updateGameAPI(Game $game, UpdateGameRequest $request)
    {
        Gate::authorize('update', $game);

        $data = $request->validated();

        $slug = Str::slug($data['title']);

        $data['slug'] = $slug;

        $game->update($data);

        $game->genres()->sync($data['genre_ids']);

        $game->platforms()->sync($data['platform_ids']);

        return new GameResource($game->load('genres', 'platforms'));
    }

    public function deleteGameAPI(Game $game)
    {
        Gate::authorize('delete', $game);

        $game->delete();

        return response()->noContent();
    }
}
