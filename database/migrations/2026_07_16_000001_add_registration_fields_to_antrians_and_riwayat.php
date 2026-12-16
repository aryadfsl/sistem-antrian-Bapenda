<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antrians', function (Blueprint $table) {
            if (! Schema::hasColumn('antrians', 'nama_lengkap')) {
                $table->string('nama_lengkap', 150)->nullable()->after('status');
                $table->string('jenis_layanan', 150)->nullable()->after('nama_lengkap');
                $table->string('jenis_layanan_lainnya', 150)->nullable()->after('jenis_layanan');
                $table->text('keperluan')->nullable()->after('jenis_layanan_lainnya');
                $table->string('nomor_whatsapp', 20)->nullable()->after('keperluan');
            }
        });

        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (! Schema::hasColumn('riwayat_antrian', 'nama_lengkap')) {
                $table->string('nama_lengkap', 150)->nullable()->after('user_id');
                $table->string('jenis_layanan', 150)->nullable()->after('nama_lengkap');
                $table->string('jenis_layanan_lainnya', 150)->nullable()->after('jenis_layanan');
                $table->text('keperluan')->nullable()->after('jenis_layanan_lainnya');
                $table->string('nomor_whatsapp', 20)->nullable()->after('keperluan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_antrian', 'nama_lengkap')) {
                $table->dropColumn([
                    'nama_lengkap',
                    'jenis_layanan',
                    'jenis_layanan_lainnya',
                    'keperluan',
                    'nomor_whatsapp',
                ]);
            }
        });

        Schema::table('antrians', function (Blueprint $table) {
            if (Schema::hasColumn('antrians', 'nama_lengkap')) {
                $table->dropColumn([
                    'nama_lengkap',
                    'jenis_layanan',
                    'jenis_layanan_lainnya',
                    'keperluan',
                    'nomor_whatsapp',
                ]);
            }
        });
    }
};
