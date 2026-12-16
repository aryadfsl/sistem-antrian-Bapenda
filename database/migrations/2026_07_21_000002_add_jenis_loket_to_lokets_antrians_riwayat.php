<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lokets', function (Blueprint $table) {
            if (! Schema::hasColumn('lokets', 'jenis_loket')) {
                $table->string('jenis_loket', 20)->default('umum')->after('nomor');
            }
        });

        Schema::table('antrians', function (Blueprint $table) {
            if (! Schema::hasColumn('antrians', 'jenis_loket')) {
                $table->string('jenis_loket', 20)->default('umum')->after('tanggal');
            }
        });

        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (! Schema::hasColumn('riwayat_antrian', 'jenis_loket')) {
                $table->string('jenis_loket', 20)->default('umum')->after('tanggal');
            }
        });

        DB::statement("UPDATE lokets SET jenis_loket = 'bphtb' WHERE nama LIKE '%BPHTB%' OR nomor = 6");
        DB::statement("UPDATE antrians SET jenis_loket = CASE WHEN nomor LIKE 'B%' OR UPPER(TRIM(jenis_layanan)) = 'BPHTB' THEN 'bphtb' ELSE 'umum' END");
        DB::statement("UPDATE riwayat_antrian SET jenis_loket = CASE WHEN nomor LIKE 'B%' OR UPPER(TRIM(jenis_layanan)) = 'BPHTB' THEN 'bphtb' ELSE 'umum' END");

        if (Schema::hasIndex('antrians', 'antrians_tanggal_urutan_unique')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->dropUnique(['tanggal', 'urutan']);
            });
        }

        if (! Schema::hasIndex('antrians', 'antrians_tanggal_jenis_loket_urutan_unique')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->unique(['tanggal', 'jenis_loket', 'urutan']);
            });
        }

        if (! Schema::hasIndex('antrians', 'antrians_tanggal_jenis_loket_status_urutan_index')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->index(['tanggal', 'jenis_loket', 'status', 'urutan']);
            });
        }

        if (! Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_jenis_loket_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->index(['tanggal', 'jenis_loket']);
            });
        }

        if (! Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_jenis_loket_loket_id_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->index(['tanggal', 'jenis_loket', 'loket_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_jenis_loket_loket_id_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->dropIndex(['tanggal', 'jenis_loket', 'loket_id']);
            });
        }

        if (Schema::hasIndex('riwayat_antrian', 'riwayat_antrian_tanggal_jenis_loket_index')) {
            Schema::table('riwayat_antrian', function (Blueprint $table) {
                $table->dropIndex(['tanggal', 'jenis_loket']);
            });
        }

        if (Schema::hasIndex('antrians', 'antrians_tanggal_jenis_loket_status_urutan_index')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->dropIndex(['tanggal', 'jenis_loket', 'status', 'urutan']);
            });
        }

        if (Schema::hasIndex('antrians', 'antrians_tanggal_jenis_loket_urutan_unique')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->dropUnique(['tanggal', 'jenis_loket', 'urutan']);
            });
        }

        if (! Schema::hasIndex('antrians', 'antrians_tanggal_urutan_unique')) {
            Schema::table('antrians', function (Blueprint $table) {
                $table->unique(['tanggal', 'urutan']);
            });
        }

        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_antrian', 'jenis_loket')) {
                $table->dropColumn('jenis_loket');
            }
        });

        Schema::table('antrians', function (Blueprint $table) {
            if (Schema::hasColumn('antrians', 'jenis_loket')) {
                $table->dropColumn('jenis_loket');
            }
        });

        Schema::table('lokets', function (Blueprint $table) {
            if (Schema::hasColumn('lokets', 'jenis_loket')) {
                $table->dropColumn('jenis_loket');
            }
        });
    }
};
