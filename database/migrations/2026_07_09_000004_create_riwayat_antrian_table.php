<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_antrian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('antrian_id')->nullable()->unique()->constrained('antrians')->nullOnDelete();
            $table->string('nomor', 10);
            $table->date('tanggal');
            $table->foreignId('loket_id')->nullable()->constrained('lokets')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_lengkap', 150)->nullable();
            $table->string('jenis_layanan', 150)->nullable();
            $table->string('jenis_layanan_lainnya', 150)->nullable();
            $table->text('keperluan')->nullable();
            $table->string('nomor_whatsapp', 20)->nullable();
            $table->string('status');
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->unsignedInteger('durasi_detik')->nullable();
            $table->timestamps();

            $table->index(['tanggal', 'loket_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_antrian');
    }
};
