<?php

use App\Services\TvDisplayService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('settings')->where('key', TvDisplayService::VIDEO_KEY)->exists()) {
            DB::table('settings')->insert([
                'key' => TvDisplayService::VIDEO_KEY,
                'value' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! DB::table('settings')->where('key', TvDisplayService::RUNNING_TEXT_KEY)->exists()) {
            DB::table('settings')->insert([
                'key' => TvDisplayService::RUNNING_TEXT_KEY,
                'value' => TvDisplayService::DEFAULT_RUNNING_TEXT,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', [TvDisplayService::VIDEO_KEY, TvDisplayService::RUNNING_TEXT_KEY])
            ->delete();
    }
};
