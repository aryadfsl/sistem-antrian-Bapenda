<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antrians', function (Blueprint $table) {
            if (! Schema::hasColumn('antrians', 'almost_called_whatsapp_sent')) {
                $table->boolean('almost_called_whatsapp_sent')->default(false)->after('nomor_whatsapp');
            }
        });

        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (! Schema::hasColumn('riwayat_antrian', 'almost_called_whatsapp_sent')) {
                $table->boolean('almost_called_whatsapp_sent')->default(false)->after('nomor_whatsapp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_antrian', function (Blueprint $table) {
            if (Schema::hasColumn('riwayat_antrian', 'almost_called_whatsapp_sent')) {
                $table->dropColumn('almost_called_whatsapp_sent');
            }
        });

        Schema::table('antrians', function (Blueprint $table) {
            if (Schema::hasColumn('antrians', 'almost_called_whatsapp_sent')) {
                $table->dropColumn('almost_called_whatsapp_sent');
            }
        });
    }
};
