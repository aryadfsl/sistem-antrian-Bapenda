<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Antrian extends Model
{
    public const MENUNGGU = 'MENUNGGU';
    public const DIPANGGIL = 'DIPANGGIL';
    public const SEDANG_DILAYANI = 'SEDANG_DILAYANI';
    public const SKIP = 'SKIP';
    public const SELESAI = 'SELESAI';

    protected $fillable = [
        'nomor',
        'urutan',
        'tanggal',
        'jenis_loket',
        'status',
        'nama_lengkap',
        'jenis_layanan',
        'jenis_layanan_lainnya',
        'keperluan',
        'nomor_whatsapp',
        'almost_called_whatsapp_sent',
        'loket_id',
        'user_id',
        'dipanggil_at',
        'service_started_at',
        'service_finished_at',
        'service_duration',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis_loket' => 'string',
            'almost_called_whatsapp_sent' => 'boolean',
            'dipanggil_at' => 'datetime',
            'service_started_at' => 'datetime',
            'service_finished_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function jenisLabel(): string
    {
        return $this->jenis_loket === Loket::JENIS_BPHTB ? 'BPHTB' : 'Umum';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::MENUNGGU => 'Menunggu',
            self::DIPANGGIL => 'Dipanggil',
            self::SEDANG_DILAYANI => 'Sedang Dilayani',
            self::SKIP => 'Skip',
            self::SELESAI => 'Selesai',
            default => $this->status,
        };
    }

    public function scopeHariIni(Builder $query): Builder
    {
        return $query->whereDate('tanggal', today());
    }

    public function scopeUntukJenisLoket(Builder $query, string $jenisLoket): Builder
    {
        return $query->where('jenis_loket', $jenisLoket);
    }

    public function scopeUntukLoket(Builder $query, Loket $loket): Builder
    {
        return $query->untukJenisLoket($loket->jenis_loket ?? Loket::JENIS_UMUM);
    }

    public function loket()
    {
        return $this->belongsTo(Loket::class);
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function layananOptions(): array
    {
        return [
            'Pajak Hotel',
            'Pajak Restoran',
            'Pajak Hiburan',
            'Pajak Parkir',
            'PBB',
            'Reklame',
            'PAT',
            'BPHTB',
            'Lainnya',
        ];
    }

    public static function jenisLoketUntukLayanan(?string $jenisLayanan): string
    {
        return strtoupper(trim((string) $jenisLayanan)) === 'BPHTB'
            ? Loket::JENIS_BPHTB
            : Loket::JENIS_UMUM;
    }
}
