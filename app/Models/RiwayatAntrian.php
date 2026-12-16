<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatAntrian extends Model
{
    protected $table = 'riwayat_antrian';

    protected $fillable = [
        'antrian_id',
        'nomor',
        'tanggal',
        'jenis_loket',
        'loket_id',
        'user_id',
        'nama_lengkap',
        'jenis_layanan',
        'jenis_layanan_lainnya',
        'keperluan',
        'nomor_whatsapp',
        'almost_called_whatsapp_sent',
        'status',
        'mulai_at',
        'selesai_at',
        'durasi_detik',
        'service_started_at',
        'service_finished_at',
        'service_duration',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis_loket' => 'string',
            'almost_called_whatsapp_sent' => 'boolean',
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'service_started_at' => 'datetime',
            'service_finished_at' => 'datetime',
        ];
    }

    public function jenisLabel(): string
    {
        return $this->jenis_loket === Loket::JENIS_BPHTB ? 'BPHTB' : 'Umum';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            Antrian::MENUNGGU => 'Menunggu',
            Antrian::DIPANGGIL => 'Dipanggil',
            Antrian::SEDANG_DILAYANI => 'Sedang Dilayani',
            Antrian::SKIP => 'Skip',
            Antrian::SELESAI => 'Selesai',
            default => $this->status,
        };
    }

    public function loket()
    {
        return $this->belongsTo(Loket::class);
    }
}
