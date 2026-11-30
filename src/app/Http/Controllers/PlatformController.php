<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlatformResource;
use App\Models\Platform;

class PlatformController extends Controller
{
    public function listAllPlatformsAPI()
    {
        $platforms = Platform::all();

        return PlatformResource::collection($platforms);
    }
}
