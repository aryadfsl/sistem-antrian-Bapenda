<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PetugasLoketController extends Controller
{
    public function index(Request $request)
    {
        $loket = $request->user()->loket;

        return view('loket.index', [
            'active' => $loket
                ? $this->activeQueue($request)
                : null,
            'waitingQueuesCount' => $loket ? $this->waitingQueuesCount($loket) : 0,
        ]);
    }

    public function next(Request $request, QueueService $queueService)
    {
        $antrian = $queueService->next($request->user());

        if ($request->expectsJson()) {
            return $this->queueJson($request, $antrian, $antrian?->nomor ?? 'Belum ada antrian menunggu.');
        }

        return back()
            ->with($antrian ? 'called' : 'status', $antrian?->nomor ?? 'Belum ada antrian menunggu.')
            ->with('loket', $antrian?->loket?->nomor);
    }

    public function start(Request $request, QueueService $queueService)
    {
        $antrian = $queueService->startService($request->user());
        $message = $antrian
            ? 'Pelayanan dimulai untuk '.$antrian->nomor.'.'
            : 'Belum ada antrian yang sedang dipanggil.';

        if ($request->expectsJson()) {
            return $this->queueJson($request, $antrian, $message);
        }

        return back()->with('status', $message);
    }

    public function current(Request $request)
    {
        $loket = $request->user()->loket;

        return $this->queueJson($request, $loket ? $this->activeQueue($request) : null);
    }

    public function recall(Request $request)
    {
        $loket = $request->user()->loket;

        $antrian = $loket
            ? $this->activeQueue($request)
            : null;

        return back()
            ->with($antrian ? 'called' : 'status', $antrian?->nomor ?? 'Belum ada antrian yang sedang dipanggil.')
            ->with('loket', $antrian?->loket?->nomor);
    }

    public function skip(Request $request, QueueService $queueService)
    {
        $antrian = $queueService->skip($request->user());
        $message = $antrian
            ? 'Antrian '.$antrian->nomor.' ditandai SKIP. Tekan NEXT untuk memanggil antrean berikutnya.'
            : 'Belum ada antrian aktif yang dapat ditandai SKIP.';

        if ($request->expectsJson()) {
            return $this->queueJson($request, $antrian, $message);
        }

        return back()->with('status', $message);
    }

    public function complete(Request $request, QueueService $queueService)
    {
        $antrian = $queueService->complete($request->user());
        $message = $antrian
            ? 'Antrian '.$antrian->nomor.' selesai dilayani. Tekan NEXT untuk memanggil antrean berikutnya.'
            : 'Belum ada antrian aktif yang dapat diselesaikan.';

        if ($request->expectsJson()) {
            return $this->queueJson($request, $antrian, $message);
        }

        return back()->with('status', $message);
    }

    private function activeQueue(Request $request): ?Antrian
    {
        $loket = $request->user()->loket;

        if (! $loket) {
            return null;
        }

        return Antrian::query()
            ->with('loket')
            ->hariIni()
            ->where('user_id', $request->user()->id)
            ->untukLoket($loket)
            ->whereIn('status', [Antrian::DIPANGGIL, Antrian::SEDANG_DILAYANI, Antrian::SKIP, Antrian::SELESAI])
            ->latest('dipanggil_at')
            ->latest('updated_at')
            ->first();
    }

    private function queueJson(Request $request, ?Antrian $antrian = null, ?string $message = null): JsonResponse
    {
        $loket = $request->user()->loket;
        $active = $antrian ?: ($loket ? $this->activeQueue($request) : null);

        return response()->json([
            'nomor' => $active?->nomor,
            'loket' => $active?->loket?->nomor,
            'status' => $active?->status,
            'status_label' => $active?->statusLabel(),
            'is_calling' => $active?->status === Antrian::DIPANGGIL,
            'can_start' => $active?->status === Antrian::DIPANGGIL,
            'message' => $message,
            'waiting_count' => $loket ? $this->waitingQueuesCount($loket) : 0,
        ]);
    }

    private function waitingQueuesCount($loket): int
    {
        return Antrian::query()
            ->hariIni()
            ->untukLoket($loket)
            ->where('status', Antrian::MENUNGGU)
            ->count();
    }
}
