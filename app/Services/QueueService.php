<?php

namespace App\Services;

use App\Models\Antrian;
use App\Models\Loket;
use App\Models\RiwayatAntrian;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class QueueService
{
    public function __construct(
        private readonly FonnteService $fonnteService,
    ) {
    }

    public function createTicket(array $data = []): Antrian
    {
        if (! empty($data['nomor_whatsapp'])) {
            $data['nomor_whatsapp'] = $this->fonnteService->normalizePhone((string) $data['nomor_whatsapp']);
        }

        return $this->createTicketWithRetry($data);
    }

    public function next(User $petugas): ?Antrian
    {
        $loket = $petugas->loket;

        if (! $loket || ! $loket->is_active) {
            throw new RuntimeException('Petugas tidak memiliki loket aktif yang ditugaskan.');
        }

        $result = DB::transaction(function () use ($petugas, $loket) {
            $current = Antrian::query()
                ->hariIni()
                ->where('user_id', $petugas->id)
                ->untukLoket($loket)
                ->whereIn('status', $this->activeStatuses())
                ->lockForUpdate()
                ->first();

            if ($current) {
                return [
                    'called' => $current->fresh('loket'),
                    'next_waiting_id' => null,
                ];
            }

            return $this->callNextWaiting($petugas, $loket);
        });

        if (! $result) {
            return null;
        }

        $called = $result['called'];
        $this->dispatchAlmostCalledForNextWaiting($result['next_waiting_id'], $called);

        return $called;
    }

    public function startService(User $petugas): ?Antrian
    {
        return DB::transaction(function () use ($petugas) {
            $loket = $petugas->loket;

            if (! $loket) {
                return null;
            }

            $antrian = Antrian::query()
                ->hariIni()
                ->where('user_id', $petugas->id)
                ->untukLoket($loket)
                ->where('status', Antrian::DIPANGGIL)
                ->lockForUpdate()
                ->first();

            if (! $antrian) {
                return null;
            }

            $startedAt = now();

            $antrian->update([
                'status' => Antrian::SEDANG_DILAYANI,
                'service_started_at' => $antrian->service_started_at ?: $startedAt,
            ]);

            return $antrian->fresh('loket');
        });
    }

    public function skip(User $petugas): ?Antrian
    {
        return $this->finishActive($petugas, Antrian::SKIP);
    }

    public function complete(User $petugas): ?Antrian
    {
        return $this->finishActive($petugas, Antrian::SELESAI);
    }

    public function resetToday(): int
    {
        return $this->resetDate(today('Asia/Jakarta'));
    }

    public function resetDate(Carbon|string $date): int
    {
        $date = $date instanceof Carbon
            ? $date->toDateString()
            : Carbon::parse($date, 'Asia/Jakarta')->toDateString();

        return DB::transaction(function () use ($date) {
            $items = Antrian::query()
                ->whereDate('tanggal', $date)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                return 0;
            }

            $now = now();
            $rows = $items->map(fn (Antrian $antrian) => $this->historyPayload(
                $antrian,
                $antrian->status,
                $antrian->selesai_at ?: $now,
                $now,
            ))->all();

            RiwayatAntrian::query()->upsert(
                $rows,
                ['antrian_id'],
                [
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
                    'updated_at',
                ],
            );

            Antrian::query()
                ->whereDate('tanggal', $date)
                ->delete();

            return $items->count();
        });
    }

    private function finishActive(User $petugas, string $status): ?Antrian
    {
        return DB::transaction(function () use ($petugas, $status) {
            $loket = $petugas->loket;

            if (! $loket) {
                return null;
            }

            $antrian = Antrian::query()
                ->hariIni()
                ->where('user_id', $petugas->id)
                ->untukLoket($loket)
                ->whereIn('status', $this->activeStatuses())
                ->lockForUpdate()
                ->first();

            if (! $antrian) {
                return null;
            }

            $finishedAt = now();
            $startedAt = $antrian->service_started_at;
            $serviceDuration = $startedAt ? $startedAt->diffInSeconds($finishedAt) : null;

            $antrian->update([
                'status' => $status,
                'service_finished_at' => $startedAt ? $finishedAt : $antrian->service_finished_at,
                'service_duration' => $serviceDuration,
                'selesai_at' => $finishedAt,
            ]);

            $this->recordHistory($antrian, $status, $antrian->selesai_at);

            return $antrian->fresh('loket');
        });
    }

    private function recordHistory(Antrian $antrian, string $status, $selesaiAt = null): void
    {
        RiwayatAntrian::query()->updateOrCreate(
            ['antrian_id' => $antrian->id],
            $this->historyPayload($antrian, $status, $selesaiAt)
        );
    }

    private function createTicketWithRetry(array $data): Antrian
    {
        $lastException = null;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $tanggal = today()->toDateString();
            $jenisLoket = $this->jenisLoketFromTicketData($data);
            $prefix = $this->prefixForJenisLoket($jenisLoket);
            $lockName = "antrian:create:{$tanggal}:{$jenisLoket}";
            $locked = false;

            try {
                $this->acquireQueueLock($lockName);
                $locked = true;

                return DB::transaction(function () use ($data, $tanggal, $jenisLoket, $prefix) {
                    $lastNumber = Antrian::query()
                        ->whereDate('tanggal', $tanggal)
                        ->where('jenis_loket', $jenisLoket)
                        ->lockForUpdate()
                        ->max('urutan') ?? 0;

                    $urutan = $lastNumber + 1;

                    $antrian = Antrian::query()->create([
                        'nomor' => $prefix.str_pad((string) $urutan, 3, '0', STR_PAD_LEFT),
                        'urutan' => $urutan,
                        'tanggal' => $tanggal,
                        'jenis_loket' => $jenisLoket,
                        'status' => Antrian::MENUNGGU,
                        'nama_lengkap' => $data['nama_lengkap'] ?? null,
                        'jenis_layanan' => $data['jenis_layanan'] ?? null,
                        'jenis_layanan_lainnya' => $data['jenis_layanan_lainnya'] ?? null,
                        'keperluan' => $data['keperluan'] ?? null,
                        'nomor_whatsapp' => $data['nomor_whatsapp'] ?? null,
                    ]);

                    if ($urutan === 1) {
                        $antrian->setAttribute('should_queue_initial_almost_called', true);
                    }

                    return $antrian;
                }, 3);
            } catch (QueryException $exception) {
                $lastException = $exception;

                if (! $this->isDuplicateQueueNumber($exception) || $attempt === 3) {
                    throw $exception;
                }

                usleep(50000);
            } finally {
                if ($locked) {
                    $this->releaseQueueLock($lockName);
                }
            }
        }

        throw $lastException ?? new RuntimeException('Gagal membuat nomor antrian.');
    }

    private function historyPayload(Antrian $antrian, string $status, $selesaiAt = null, $timestamp = null): array
    {
        $timestamp ??= now();
        $serviceStartedAt = $antrian->service_started_at;
        $serviceFinishedAt = $antrian->service_finished_at ?: $selesaiAt;
        $serviceDuration = $antrian->service_duration;

        if ($serviceDuration === null && $serviceStartedAt && $serviceFinishedAt) {
            $serviceDuration = $serviceStartedAt->diffInSeconds($serviceFinishedAt);
        }

        return [
            'antrian_id' => $antrian->id,
            'nomor' => $antrian->nomor,
            'tanggal' => $antrian->tanggal,
            'jenis_loket' => $antrian->jenis_loket,
            'loket_id' => $antrian->loket_id,
            'user_id' => $antrian->user_id,
            'nama_lengkap' => $antrian->nama_lengkap,
            'jenis_layanan' => $antrian->jenis_layanan,
            'jenis_layanan_lainnya' => $antrian->jenis_layanan_lainnya,
            'keperluan' => $antrian->keperluan,
            'nomor_whatsapp' => $antrian->nomor_whatsapp,
            'almost_called_whatsapp_sent' => $antrian->almost_called_whatsapp_sent,
            'status' => $status,
            'mulai_at' => $serviceStartedAt ?: $antrian->dipanggil_at,
            'selesai_at' => $serviceFinishedAt,
            'durasi_detik' => $serviceDuration,
            'service_started_at' => $serviceStartedAt,
            'service_finished_at' => $serviceFinishedAt,
            'service_duration' => $serviceDuration,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    private function callNextWaiting(User $petugas, Loket $loket): ?array
    {
        $antrian = Antrian::query()
            ->hariIni()
            ->untukLoket($loket)
            ->where('status', Antrian::MENUNGGU)
            ->orderBy('urutan')
            ->lockForUpdate()
            ->first();

        if (! $antrian) {
            return null;
        }

        $antrian->update([
            'status' => Antrian::DIPANGGIL,
            'loket_id' => $petugas->loket_id,
            'user_id' => $petugas->id,
            'jenis_loket' => $loket->jenis_loket,
            'dipanggil_at' => now(),
            'service_started_at' => null,
            'service_finished_at' => null,
            'service_duration' => null,
        ]);

        $nextWaiting = Antrian::query()
            ->hariIni()
            ->untukLoket($loket)
            ->where('status', Antrian::MENUNGGU)
            ->orderBy('urutan')
            ->lockForUpdate()
            ->first();

        return [
            'called' => $antrian->fresh('loket'),
            'next_waiting_id' => $nextWaiting?->id,
        ];
    }

    private function activeStatuses(): array
    {
        return [Antrian::DIPANGGIL, Antrian::SEDANG_DILAYANI];
    }

    private function jenisLoketFromTicketData(array $data): string
    {
        return Antrian::jenisLoketUntukLayanan($data['jenis_layanan'] ?? null);
    }

    private function dispatchAlmostCalledForNextWaiting(?int $nextWaitingId, Antrian $called): void
    {
        if (! $nextWaitingId) {
            Log::info('No waiting queue found.', [
                'called_antrian_id' => $called->id,
                'called_nomor' => $called->nomor,
                'jenis_loket' => $called->jenis_loket,
            ]);

            return;
        }

        $nextWaiting = Antrian::query()->find($nextWaitingId);

        if (! $nextWaiting) {
            Log::info('No waiting queue found.', [
                'called_antrian_id' => $called->id,
                'called_nomor' => $called->nomor,
                'next_waiting_id' => $nextWaitingId,
            ]);

            return;
        }

        Log::info('Found next waiting queue.', [
            'called_antrian_id' => $called->id,
            'called_nomor' => $called->nomor,
            'next_antrian_id' => $nextWaiting->id,
            'next_nomor' => $nextWaiting->nomor,
            'jenis_loket' => $nextWaiting->jenis_loket,
        ]);

        if ($nextWaiting->almost_called_whatsapp_sent) {
            Log::info('Almost-called WhatsApp already sent.', [
                'antrian_id' => $nextWaiting->id,
                'nomor' => $nextWaiting->nomor,
            ]);

            return;
        }

        Log::info('Dispatching almost-called WhatsApp.', [
            'antrian_id' => $nextWaiting->id,
            'nomor' => $nextWaiting->nomor,
            'queue' => 'whatsapp',
            'queue_connection' => config('services.fonnte.queue_connection', 'database'),
        ]);

        $this->fonnteService->queueAlmostCalledNotification($nextWaiting);
    }

    public function queueInitialAlmostCalledNotificationIfNeeded(Antrian $antrian): bool
    {
        if (! $antrian->getAttribute('should_queue_initial_almost_called')) {
            return false;
        }

        $delay = $this->fonnteService->messageInterval() * 2;

        return $this->fonnteService->queueAlmostCalledNotification($antrian, $delay);
    }

    private function prefixForJenisLoket(string $jenisLoket): string
    {
        return Loket::prefixForJenis($jenisLoket);
    }

    private function acquireQueueLock(string $lockName): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $result = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [$lockName]);

        if ((int) ($result->acquired ?? 0) !== 1) {
            throw new RuntimeException('Gagal mengunci proses pembuatan nomor antrian.');
        }
    }

    private function releaseQueueLock(string $lockName): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
    }

    private function isDuplicateQueueNumber(QueryException $exception): bool
    {
        return $exception->getCode() === '23000'
            || str_contains($exception->getMessage(), 'antrians_tanggal_jenis_loket_urutan_unique')
            || str_contains($exception->getMessage(), 'antrians_tanggal_urutan_unique')
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
