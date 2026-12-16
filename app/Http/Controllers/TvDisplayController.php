<?php

namespace App\Http\Controllers;

use App\Services\TvDisplayService;

class TvDisplayController extends Controller
{
    public function index(TvDisplayService $tvDisplayService)
    {
        return view('tv.index', $tvDisplayService->settings());
    }

    public function data(TvDisplayService $tvDisplayService)
    {
        return response()->json($tvDisplayService->queueData());
    }
}
