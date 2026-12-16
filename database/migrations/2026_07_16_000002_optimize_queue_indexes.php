<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('antrians', 'antrians_tanggal_status_urutan_index')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->index(['tanggal', 'status', 'urutan']);
            });
        }

        if (! Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_antrian_id_unique')) {
            if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement(
                    'DELETE r1 FROM riwayat_antrian r1
                     INNER JOIN riwayat_antrian r2
                        ON r1.antrian_id = r2.antrian_id
                       AND r1.id < r2.id
                     WHERE r1.antrian_id IS NOT NULL'
                );
            }

            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->unique('antrian_id');
            });
        }

        if (! Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_loket_id_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->index(['tanggal', 'loket_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_loket_id_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->dropIndex(['tanggal', 'loket_id']);
            });
        }

        if (Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_antrian_id_unique')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->dropUnique(['antrian_id']);
            });
        }

        if (Schema::hasIndex('antrians', 'antrians_tanggal_status_urutan_index')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->dropIndex(['tanggal', 'status', 'urutan']);
            });
        }
    }
};
