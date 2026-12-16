<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Loket extends Model
{
    public const JENIS_UMUM = 'umum';
    public const JENIS_BPHTB = 'bphtb';

    protected $fillable = ['nama', 'nomor', 'jenis_loket', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function antrians()
    {
        return $this->hasMany(Antrian::class);
    }

    public function petugas()
    {
        return $this->hasOne(User::class)->where('role', 'petugas');
    }

    public static function jenisOptions(): array
    {
        return [
            self::JENIS_UMUM => 'Umum',
            self::JENIS_BPHTB => 'BPHTB',
        ];
    }

    public function jenisLabel(): string
    {
        return self::jenisOptions()[$this->jenis_loket] ?? 'Umum';
    }

    public function prefix(): string
    {
        return self::prefixForJenis($this->jenis_loket);
    }

    public static function prefixForJenis(?string $jenisLoket): string
    {
        return $jenisLoket === self::JENIS_BPHTB ? 'B' : 'A';
    }
}
