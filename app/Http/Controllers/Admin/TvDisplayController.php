<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTvDisplayRequest;
use App\Services\TvDisplayService;

class TvDisplayController extends Controller
{
    public function edit(TvDisplayService $tvDisplayService)
    {
        return view('admin.tv-display.edit', $tvDisplayService->settings());
    }

    public function update(UpdateTvDisplayRequest $request, TvDisplayService $tvDisplayService)
    {
        $tvDisplayService->update(
            $request->file('video'),
            $request->validated('running_text'),
        );

        return back()->with('status', 'Pengaturan TV Display berhasil disimpan.');
    }

    public function destroy(TvDisplayService $tvDisplayService)
    {
        $tvDisplayService->deleteVideo();

        return back()->with('status', 'Video TV Display berhasil dihapus.');
    }
}
