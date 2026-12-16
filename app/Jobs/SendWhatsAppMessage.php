<?php

namespace App\Jobs;

use App\Models\Antrian;
use App\Services\FonnteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const TYPE_QUEUE_CREATED = 'queue_created';
    public const TYPE_ALMOST_CALLED = 'almost_called';

    public int $tries = 0;

    public function __construct(
        private readonly int $antrianId,
        private readonly string $messageType = self::TYPE_QUEUE_CREATED,
    ) {
        $this->onQueue('whatsapp');
    }

    public function handle(FonnteService $fonnteService): void
    {
        $antrian = Antrian::query()->find($this->antrianId);

        if (! $antrian) {
            Log::warning('Fonnte WhatsApp job skipped because queue data was not found.', [
                'antrian_id' => $this->antrianId,
            ]);

            return;
        }

        Log::info('Fonnte WhatsApp job started.', [
            'antrian_id' => $antrian->id,
            'nomor_antrean' => $antrian->nomor,
            'phone' => $antrian->nomor_whatsapp,
            'message_type' => $this->messageType,
            'queue' => $this->queue,
            'queue_connection' => config('services.fonnte.queue_connection', 'database'),
            'attempted_at' => now()->toDateTimeString(),
        ]);

        if ($this->messageType === self::TYPE_ALMOST_CALLED && $antrian->almost_called_whatsapp_sent) {
            Log::info('Almost-called WhatsApp already sent.', [
                'antrian_id' => $antrian->id,
                'nomor_antrean' => $antrian->nomor,
            ]);

            return;
        }

        $accepted = $this->messageType === self::TYPE_ALMOST_CALLED
            ? $fonnteService->sendAlmostCalled($antrian)
            : $fonnteService->sendQueueCreated($antrian);

        if (! $accepted) {
            Log::error('Fonnte WhatsApp job was processed but message was not accepted by Fonnte.', [
                'antrian_id' => $antrian->id,
                'nomor_antrean' => $antrian->nomor,
                'phone' => $antrian->nomor_whatsapp,
                'message_type' => $this->messageType,
                'queue' => $this->queue,
                'queue_connection' => config('services.fonnte.queue_connection', 'database'),
            ]);

            return;
        }

        Log::info('Fonnte WhatsApp job finished.', [
            'antrian_id' => $antrian->id,
            'nomor_antrean' => $antrian->nomor,
            'phone' => $antrian->nomor_whatsapp,
            'message_type' => $this->messageType,
            'queue' => $this->queue,
            'queue_connection' => config('services.fonnte.queue_connection', 'database'),
        ]);

        if ($this->messageType === self::TYPE_ALMOST_CALLED) {
            $antrian->forceFill([
                'almost_called_whatsapp_sent' => true,
            ])->save();

            Log::info('Almost-called WhatsApp successfully sent.', [
                'antrian_id' => $antrian->id,
                'nomor_antrean' => $antrian->nomor,
            ]);
        }
    }

    public function antrianId(): int
    {
        return $this->antrianId;
    }

    public function messageType(): string
    {
        return $this->messageType;
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Fonnte WhatsApp job failed.', [
            'antrian_id' => $this->antrianId,
            'message_type' => $this->messageType,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
