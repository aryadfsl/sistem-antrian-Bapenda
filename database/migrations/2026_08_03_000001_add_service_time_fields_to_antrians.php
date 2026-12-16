<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antrians', function (Blueprint $table) {
            if (! Schema::hasColumn('antrians', 'service_started_at')) {
                $table->timestamp('service_started_at')->nullable()->after('dipanggil_at');
            }

            if (! Schema::hasColumn('antrians', 'service_finished_at')) {
                $table->timestamp('service_finished_at')->nullable()->after('service_started_at');
            }

            if (! Schema::hasColumn('antrians', 'service_duration')) {
                $table->unsignedInteger('service_duration')->nullable()->after('service_finished_at');
            }
        });

        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (! Schema::hasColumn('riwayat_antrian', 'service_started_at')) {
                $table->timestamp('service_started_at')->nullable()->after('durasi_detik');
            }

            if (! Schema::hasColumn('riwayat_antrian', 'service_finished_at')) {
                $table->timestamp('service_finished_at')->nullable()->after('service_started_at');
            }

            if (! Schema::hasColumn('riwayat_antrian', 'service_duration')) {
                $table->unsignedInteger('service_duration')->nullable()->after('service_finished_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_antrian', function (Blueprint $table) {
            foreach (['service_duration', 'service_finished_at', 'service_started_at'] as $column) {
                if (Schema::hasColumn('riwayat_antrian', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('antrians', function (Blueprint $table) {
            foreach (['service_duration', 'service_finished_at', 'service_started_at'] as $column) {
                if (Schema::hasColumn('antrians', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
