<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('antrians', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 10);
            $table->unsignedInteger('urutan');
            $table->date('tanggal');
            $table->string('status')->default('MENUNGGU');
            $table->string('nama_lengkap', 150)->nullable();
            $table->string('jenis_layanan', 150)->nullable();
            $table->string('jenis_layanan_lainnya', 150)->nullable();
            $table->text('keperluan')->nullable();
            $table->string('nomor_whatsapp', 20)->nullable();
            $table->foreignId('loket_id')->nullable()->constrained('lokets')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dipanggil_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->unique(['tanggal', 'urutan']);
            $table->index(['tanggal', 'status']);
            $table->index(['tanggal', 'status', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antrians');
    }
};
