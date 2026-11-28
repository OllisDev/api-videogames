<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'release_date' => $this->release_date->format('Y-m-d'),
            'cover_url' => $this->cover_url,
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'platforms' => PlatformResource::collection($this->whenLoaded('platforms'))
        ];
    }
}
