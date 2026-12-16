<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('antrians', 'jenis_loket')) {
            DB::table('antrians')
                ->whereRaw("UPPER(TRIM(jenis_layanan)) = 'BPHTB'")
                ->update(['jenis_loket' => 'bphtb']);
        }

        if (Schema::hasColumn('riwayat_antrian', 'jenis_loket')) {
            DB::table('riwayat_antrian')
                ->whereRaw("UPPER(TRIM(jenis_layanan)) = 'BPHTB'")
                ->update(['jenis_loket' => 'bphtb']);
        }
    }

    public function down(): void
    {
        //
    }
};
