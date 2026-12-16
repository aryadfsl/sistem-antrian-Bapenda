<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Antrian;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Throwable;

class FonnteService
{
    public function queueCreatedNotification(Antrian $antrian): bool
    {
        $delay = $this->nextWhatsAppDelay();

        return $this->queueMessageOnce(
            $antrian,
            SendWhatsAppMessage::TYPE_QUEUE_CREATED,
            $delay,
        );
    }

    public function queueAlmostCalledNotification(Antrian $antrian, ?int $delay = null): bool
    {
        if ($antrian->almost_called_whatsapp_sent) {
            Log::info('Almost-called WhatsApp already sent.', [
                'antrian_id' => $antrian->id,
                'nomor' => $antrian->nomor,
            ]);

            return true;
        }

        return $this->queueMessageOnce(
            $antrian,
            SendWhatsAppMessage::TYPE_ALMOST_CALLED,
            $delay ?? 0,
        );
    }

    public function sendQueueCreated(Antrian $antrian): bool
    {
        if (empty($antrian->nomor_whatsapp)) {
            return false;
        }

        return $this->sendMessage(
            $antrian->nomor_whatsapp,
            $this->queueCreatedMessage($antrian),
        );
    }

    public function sendAlmostCalled(Antrian $antrian): bool
    {
        if (empty($antrian->nomor_whatsapp)) {
            return false;
        }

        return $this->sendMessage(
            $antrian->nomor_whatsapp,
            $this->almostCalledMessage($antrian),
        );
    }

    public function messageInterval(): int
    {
        return max(1, (int) config('services.fonnte.send_interval', 15));
    }

    public function sendMessage(string $phone, string $message): bool
    {
        return $this->sendText($phone, $message);
    }

    public function sendText(string $phone, string $message): bool
    {
        $phone = $this->normalizePhone($phone);

        if (! $this->isValidPhone($phone)) {
            Log::warning('Fonnte message skipped because phone number is invalid.', [
                'phone' => $phone,
            ]);

            return false;
        }

        $config = config('services.fonnte');
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $sendEndpoint = $this->sendEndpoint((string) ($config['send_endpoint'] ?? '/send'));
        $token = (string) ($config['token'] ?? '');
        $endpoint = $baseUrl.$sendEndpoint;
        $queueConnection = (string) config('services.fonnte.queue_connection', 'database');

        if ($baseUrl === '' || $token === '') {
            Log::warning('Fonnte configuration is incomplete.', [
                'phone' => $phone,
                'base_url' => $baseUrl,
                'send_endpoint' => $sendEndpoint,
                'token_preview' => $this->secretPreview($token),
                'queue_connection' => $queueConnection,
            ]);

            return false;
        }

        try {
            $payload = [
                'target' => $phone,
                'message' => $message,
            ];

            if (array_key_exists('connect_only', $config)) {
                $payload['connectOnly'] = filter_var($config['connect_only'], FILTER_VALIDATE_BOOL);
            }

            Log::info('Fonnte HTTP request is about to be sent.', [
                'base_url' => $baseUrl,
                'endpoint' => $endpoint,
                'send_endpoint' => $sendEndpoint,
                'token_preview' => $this->secretPreview($token),
                'queue_connection' => $queueConnection,
                'phone' => $phone,
                'message' => $message,
                'message_length' => mb_strlen($message),
                'payload_keys' => array_keys($payload),
                'payload' => $this->safePayloadForLog($payload),
            ]);

            $response = $this->fonnteHttpRequest()
                ->asForm()
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->post($endpoint, $payload);

            $responseData = $response->json();
            $responseContext = $this->responseLogContext($response, $responseData, $phone, $message);

            Log::info('Fonnte HTTP response received.', $responseContext);

            $isSuccessful = $response->successful()
                && $this->fonnteResponseIsSuccessful($responseData);

            if ($isSuccessful) {
                Log::info('Fonnte accepted message.', [
                    'phone' => $phone,
                    'http_status' => $response->status(),
                    'response_json' => $responseData,
                    'status' => data_get($responseData, 'status'),
                    'detail' => data_get($responseData, 'detail'),
                    'request_id' => data_get($responseData, 'requestid'),
                    'message_id' => $this->responseMessageId($responseData),
                    'target' => data_get($responseData, 'target'),
                    'process' => data_get($responseData, 'process'),
                ]);

                return true;
            }

            Log::error('Fonnte rejected message.', $responseContext + [
                'reason' => $this->fonnteRejectionReason($response, $responseData),
            ]);

            return false;
        } catch (Throwable $exception) {
            Log::error('Fonnte message request error.', [
                'phone' => $phone,
                'message' => $message,
                'error_message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return false;
        }
    }

    public function normalizePhone(string $phone): string
    {
        $phone = trim($phone);
        $phone = preg_replace('/[\s\-]+/', '', $phone) ?? '';
        $phone = preg_replace('/[^\d+]+/', '', $phone) ?? '';

        if (str_starts_with($phone, '+62')) {
            return '62'.substr($phone, 3);
        }

        if (str_starts_with($phone, '0')) {
            return '62'.substr($phone, 1);
        }

        if (str_starts_with($phone, '8')) {
            return '62'.$phone;
        }

        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    public function isValidPhone(string $phone): bool
    {
        return preg_match('/^628[0-9]{8,12}$/', $phone) === 1;
    }

    private function queueCreatedMessage(Antrian $antrian): string
    {
        $name = $this->customerName($antrian);

        return "Yth. Saudara/Saudari {$name},\n\n"
            ."Terima kasih telah menggunakan layanan antrean BAPENDA Kota Bandung.\n\n"
            ."Nomor antrean Anda:\n\n"
            ."{$antrian->nomor}\n\n"
            ."Silakan menunggu hingga nomor antrean Anda dipanggil.\n\n"
            ."Mohon simpan pesan ini sebagai informasi nomor antrean Anda.\n\n"
            ."Terima kasih.\n\n"
            ."BAPENDA Kota Bandung";
    }

    private function almostCalledMessage(Antrian $antrian): string
    {
        $name = $this->customerName($antrian);

        return "Yth. Saudara/Saudari {$name},\n\n"
            ."Nomor antrean Anda:\n\n"
            ."{$antrian->nomor}\n\n"
            ."sebentar lagi akan dipanggil.\n\n"
            ."Mohon segera bersiap menuju loket pelayanan agar proses pelayanan dapat berjalan dengan lancar.\n\n"
            ."Terima kasih.\n\n"
            ."BAPENDA Kota Bandung";
    }

    private function customerName(Antrian $antrian): string
    {
        return trim((string) $antrian->nama_lengkap) ?: 'Pemohon';
    }

    private function queueMessageOnce(Antrian $antrian, string $messageType, int $delay): bool
    {
        $cacheKey = $this->messageCacheKey($antrian, $messageType);

        if (! Cache::add($cacheKey, true, now()->addDay())) {
            Log::info('Fonnte WhatsApp job dispatch skipped because it was already queued.', [
                'antrian_id' => $antrian->id,
                'nomor' => $antrian->nomor,
                'message_type' => $messageType,
            ]);

            return true;
        }

        try {
            $queue = Queue::connection((string) config('services.fonnte.queue_connection', 'database'));
            $job = new SendWhatsAppMessage($antrian->id, $messageType);

            if ($delay > 0) {
                $queue->laterOn('whatsapp', now()->addSeconds($delay), $job);
            } else {
                $queue->pushOn('whatsapp', $job);
            }

            return true;
        } catch (Throwable $exception) {
            Cache::forget($cacheKey);

            Log::error('Fonnte WhatsApp job dispatch failed.', [
                'antrian_id' => $antrian->id,
                'nomor' => $antrian->nomor,
                'message_type' => $messageType,
                'error_message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function messageCacheKey(Antrian $antrian, string $messageType): string
    {
        return "fonnte:queued:{$messageType}:{$antrian->tanggal?->toDateString()}:{$antrian->id}";
    }

    private function nextWhatsAppDelay(): int
    {
        return $this->messageInterval() * ($this->pendingWhatsAppJobsCount() + 1);
    }

    private function pendingWhatsAppJobsCount(): int
    {
        if ((string) config('services.fonnte.queue_connection', 'database') !== 'database') {
            return 0;
        }

        try {
            return DB::table('jobs')->where('queue', 'whatsapp')->count();
        } catch (Throwable) {
            return 0;
        }
    }

    private function fonnteHttpRequest(): PendingRequest
    {
        $request = Http::timeout(15)
            ->retry(3, 1000, throw: false);

        if (app()->environment(['local', 'development'])) {
            return $request->withoutVerifying();
        }

        return $request;
    }

    private function sendEndpoint(string $endpoint): string
    {
        $endpoint = trim($endpoint);

        if ($endpoint === '') {
            return '/send';
        }

        return '/'.ltrim($endpoint, '/');
    }

    private function responseLogContext($response, ?array $responseData, string $phone, string $message): array
    {
        return [
            'phone' => $phone,
            'message' => $message,
            'http_status' => $response->status(),
            'headers' => $response->headers(),
            'response_body' => $response->body(),
            'response_json' => $responseData,
            'status' => data_get($responseData, 'status'),
            'detail' => data_get($responseData, 'detail'),
            'message_response' => data_get($responseData, 'message'),
            'error' => data_get($responseData, 'error'),
            'request_id' => data_get($responseData, 'requestid'),
            'message_id' => $this->responseMessageId($responseData),
            'target' => data_get($responseData, 'target'),
            'process' => data_get($responseData, 'process'),
        ];
    }

    private function secretPreview(?string $value): ?string
    {
        $value = (string) $value;

        if ($value === '') {
            return null;
        }

        if (strlen($value) <= 8) {
            return substr($value, 0, 2).'***'.substr($value, -1);
        }

        return substr($value, 0, 4).'***'.substr($value, -4);
    }

    private function safePayloadForLog(array $payload): array
    {
        return [
            'target' => $payload['target'] ?? null,
            'message' => $payload['message'] ?? null,
            'message_length' => isset($payload['message']) ? mb_strlen((string) $payload['message']) : 0,
            'connectOnly' => $payload['connectOnly'] ?? null,
        ];
    }

    private function fonnteResponseIsSuccessful(?array $responseData): bool
    {
        if (! is_array($responseData)) {
            return false;
        }

        $status = data_get($responseData, 'status');
        $detail = data_get($responseData, 'detail');
        $message = data_get($responseData, 'message');
        $error = data_get($responseData, 'error');

        if (
            $this->isFalseResponseFlag($status)
            || ! empty($error)
            || $this->containsFailureMessage($detail)
            || $this->containsFailureMessage($message)
        ) {
            return false;
        }

        return $this->isTrueResponseFlag($status);
    }

    private function isTrueResponseFlag(mixed $value): bool
    {
        return $value === true
            || $value === 1
            || (is_string($value) && in_array(strtolower($value), ['true', 'success', 'sent', 'ok', '1'], true));
    }

    private function isFalseResponseFlag(mixed $value): bool
    {
        return $value === false
            || $value === 0
            || (is_string($value) && in_array(strtolower($value), ['false', 'failed', 'error', '0'], true));
    }

    private function responseMessageId(?array $responseData): mixed
    {
        return data_get($responseData, 'id')
            ?? data_get($responseData, 'data.id')
            ?? data_get($responseData, 'message_id')
            ?? data_get($responseData, 'data.message_id');
    }

    private function fonnteRejectionReason($response, ?array $responseData): string
    {
        if (in_array($response->status(), [401, 403], true)) {
            return 'Fonnte response indicates unauthorized or invalid token.';
        }

        if (! $response->successful()) {
            return 'HTTP request was not successful.';
        }

        if (! is_array($responseData)) {
            return 'Response body is not valid JSON.';
        }

        if ($this->containsUnauthorizedMessage($responseData)) {
            return 'Fonnte response indicates unauthorized or invalid token.';
        }

        if ($this->containsDeviceOfflineMessage($responseData)) {
            return 'Fonnte response indicates device is offline or disconnected.';
        }

        if ($this->isFalseResponseFlag(data_get($responseData, 'status'))) {
            return 'Fonnte response status is false.';
        }

        if (! empty(data_get($responseData, 'error'))) {
            return 'Fonnte response contains error.';
        }

        if ($this->containsFailureMessage(data_get($responseData, 'detail')) || $this->containsFailureMessage(data_get($responseData, 'message'))) {
            return 'Fonnte response message indicates failure.';
        }

        return 'Fonnte response does not contain a clear success/status flag.';
    }

    private function containsUnauthorizedMessage(array $responseData): bool
    {
        $text = strtolower(json_encode($responseData) ?: '');

        return str_contains($text, 'unauthorized')
            || str_contains($text, 'token')
            || str_contains($text, 'invalid')
            || str_contains($text, 'auth');
    }

    private function containsDeviceOfflineMessage(array $responseData): bool
    {
        $text = strtolower(json_encode($responseData) ?: '');

        return str_contains($text, 'device')
            && (
                str_contains($text, 'offline')
                || str_contains($text, 'disconnect')
                || str_contains($text, 'not connect')
                || str_contains($text, 'expired')
            );
    }

    private function containsFailureMessage(mixed $message): bool
    {
        if (! is_string($message)) {
            return false;
        }

        $message = strtolower($message);

        return str_contains($message, 'gagal')
            || str_contains($message, 'failed')
            || str_contains($message, 'error')
            || str_contains($message, 'ditolak')
            || str_contains($message, 'rejected')
            || str_contains($message, 'offline')
            || str_contains($message, 'unauthorized')
            || str_contains($message, 'invalid');
    }
}
