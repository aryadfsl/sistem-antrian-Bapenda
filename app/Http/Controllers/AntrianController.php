<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Services\FonnteService;
use App\Services\QueueService;
use Illuminate\Http\Request;

class AntrianController extends Controller
{
    public function create()
    {
        return view('antrian.create', [
            'layananOptions' => Antrian::layananOptions(),
        ]);
    }

    public function store(Request $request, QueueService $queueService, FonnteService $fonnteService)
    {
        $rawWhatsAppNumber = trim((string) $request->input('nomor_whatsapp'));

        $request->merge([
            'nomor_whatsapp' => $fonnteService->normalizePhone($rawWhatsAppNumber),
        ]);

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'jenis_layanan' => ['required', 'string', 'in:'.implode(',', Antrian::layananOptions())],
            'jenis_layanan_lainnya' => ['required_if:jenis_layanan,Lainnya', 'nullable', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:255'],
            'nomor_whatsapp' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, string $value, $fail) use ($rawWhatsAppNumber, $fonnteService): void {
                    $rawDigits = preg_replace('/[\s\-]+/', '', $rawWhatsAppNumber) ?? '';
                    $hasAllowedInputFormat = preg_match('/^(?:8|08|628|\+628)[0-9]+$/', $rawDigits) === 1;

                    if (! $hasAllowedInputFormat || ! $fonnteService->isValidPhone($value)) {
                        $fail('Masukkan nomor WhatsApp yang valid.');
                    }
                },
            ],
        ], [
            'nomor_whatsapp.required' => 'Masukkan nomor WhatsApp yang valid.',
            'jenis_layanan_lainnya.required_if' => 'Jenis layanan lainnya wajib diisi.',
        ]);

        $antrian = $queueService->createTicket($data);
        $whatsAppQueued = $fonnteService->queueCreatedNotification($antrian);
        $queueService->queueInitialAlmostCalledNotificationIfNeeded($antrian);

        return redirect()
            ->route('antrian.success', $antrian)
            ->with('whatsapp_queued', $whatsAppQueued);
    }

    public function success(Antrian $antrian)
    {
        return view('antrian.success', [
            'antrian' => $antrian,
        ]);
    }
}
