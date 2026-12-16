<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QueueSettingController extends Controller
{
    public function edit()
    {
        return redirect()->route('admin.settings.edit');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'queue_reset_mode' => ['required', Rule::in(['manual', 'automatic'])],
            'queue_reset_time' => ['required_if:queue_reset_mode,automatic', 'date_format:H:i'],
        ]);

        Setting::query()->updateOrCreate(
            ['key' => 'queue_reset_mode'],
            ['value' => $data['queue_reset_mode']],
        );

        Setting::query()->updateOrCreate(
            ['key' => 'queue_reset_time'],
            ['value' => $data['queue_reset_time'] ?? '23:59'],
        );

        return back()->with('status', 'Pengaturan antrean berhasil disimpan.');
    }

    public function reset(QueueService $queueService)
    {
        $count = $queueService->resetToday();

        Setting::query()->updateOrCreate(
            ['key' => 'queue_reset_last_date'],
            ['value' => today('Asia/Jakarta')->toDateString()],
        );

        return back()->with('status', "{$count} antrean aktif berhasil direset.");
    }
}
