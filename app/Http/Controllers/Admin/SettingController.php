<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'settings' => Setting::query()->pluck('value', 'key'),
            'queueResetMode' => Setting::value('queue_reset_mode', 'automatic'),
            'queueResetTime' => Setting::value('queue_reset_time', '23:59'),
            'queueResetLastDate' => Setting::value('queue_reset_last_date'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama_instansi' => ['required', 'string', 'max:255'],
            'base_url_sistem' => ['required', 'url', 'max:255'],
        ]);

        $data['base_url_sistem'] = rtrim($data['base_url_sistem'], '/');

        foreach ($data as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('status', 'Pengaturan berhasil disimpan.');
    }
}
