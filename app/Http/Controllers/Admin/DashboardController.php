<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Antrian;
use App\Models\Loket;
use App\Models\RiwayatAntrian;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json($this->statistics());
        }

        return view('admin.index', [
            'dashboard' => $this->statistics(),
        ]);
    }

    private function statistics(): array
    {
        $today = today();
        $stats = $this->statusStatistics($today);

        return [
            'stats' => $stats,
            'periods' => $this->periodCounts($today),
            'rollingMonths' => $this->rollingMonthCounts($today),
            'lokets' => $this->loketActivity($today),
        ];
    }

    private function statusStatistics(Carbon $date): array
    {
        $counts = $this->statusCounts(Antrian::query(), $date);

        $stats = $this->emptyStatusStatistics();

        foreach ($stats['chart'] as $status => $value) {
            $stats['chart'][$status] = (int) ($counts[$status] ?? 0);
        }

        $stats['totalHariIni'] = array_sum($stats['chart']);
        $stats['menunggu'] = $stats['chart'][Antrian::MENUNGGU];
        $stats['dipanggil'] = $stats['chart'][Antrian::DIPANGGIL];
        $stats['skip'] = $stats['chart'][Antrian::SKIP];
        $stats['selesai'] = $stats['chart'][Antrian::SELESAI];

        return $stats;
    }

    private function emptyStatusStatistics(): array
    {
        return [
            'totalHariIni' => 0,
            'menunggu' => 0,
            'dipanggil' => 0,
            'skip' => 0,
            'selesai' => 0,
            'chart' => [
                Antrian::MENUNGGU => 0,
                Antrian::DIPANGGIL => 0,
                Antrian::SKIP => 0,
                Antrian::SELESAI => 0,
            ],
        ];
    }

    private function statusCounts($query, Carbon $date): Collection
    {
        return $query
            ->whereDate('tanggal', $date)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
    }

    private function periodCounts(Carbon $today): array
    {
        return [
            '7d' => [
                'label' => '7 Hari',
                'title' => 'Jumlah Antrean 7 Hari Terakhir',
                'items' => $this->dailyPeriodItems($today->copy()->subDays(6), $today),
            ],
            '30d' => [
                'label' => '30 Hari',
                'title' => 'Jumlah Antrean 30 Hari Terakhir',
                'items' => $this->dailyPeriodItems($today->copy()->subDays(29), $today),
            ],
            '12m' => [
                'label' => '12 Bulan',
                'title' => 'Jumlah Antrean 12 Bulan Terakhir',
                'items' => $this->rollingMonthCounts($today)['items'],
            ],
        ];
    }

    private function dailyPeriodItems(Carbon $start, Carbon $end): Collection
    {
        $counts = $this->historyCountsByDate($start, $end);
        $dayLabels = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return collect(range(0, $start->diffInDays($end)))
            ->map(function (int $offset) use ($start, $counts, $dayLabels) {
                $date = $start->copy()->addDays($offset);

                return [
                    'label' => $dayLabels[$date->isoWeekday()],
                    'short_label' => $date->diffInDays(today()) < 7 ? $dayLabels[$date->isoWeekday()] : $date->format('d/m'),
                    'date' => $date->toDateString(),
                    'value' => (int) ($counts[$date->toDateString()] ?? 0),
                ];
            })
            ->values();
    }

    private function historyCountsByDate(Carbon $start, Carbon $end): Collection
    {
        $dateExpression = $this->dateSelectExpression();

        return RiwayatAntrian::query()
            ->whereRaw("{$dateExpression} BETWEEN ? AND ?", [$start->toDateString(), $end->toDateString()])
            ->selectRaw("{$dateExpression} as date_key, COUNT(*) as total")
            ->groupBy('date_key')
            ->pluck('total', 'date_key');
    }

    private function rollingMonthCounts(Carbon $today): array
    {
        $start = $today->copy()->subMonths(11)->startOfMonth();
        $end = $today->copy()->endOfMonth();
        $counts = $this->historyCountsByMonth($start, $end);

        $items = collect(range(0, 11))
            ->map(function (int $offset) use ($start, $counts) {
                $date = $start->copy()->addMonths($offset);

                return $this->monthItem((int) $date->format('Y'), (int) $date->format('n'), $counts);
            })
            ->values();

        return [
            'items' => $items,
            'max' => max(1, $items->max('value') ?? 0),
        ];
    }

    private function historyCountsByMonth(Carbon $start, Carbon $end): Collection
    {
        $dateExpression = $this->dateSelectExpression();
        $monthExpression = $this->monthSelectExpression();

        return RiwayatAntrian::query()
            ->whereRaw("{$dateExpression} BETWEEN ? AND ?", [$start->toDateString(), $end->toDateString()])
            ->selectRaw("{$monthExpression} as month_key, COUNT(*) as total")
            ->groupBy('month_key')
            ->pluck('total', 'month_key');
    }

    private function monthSelectExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', tanggal)"
            : "DATE_FORMAT(tanggal, '%Y-%m')";
    }

    private function dateSelectExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? 'date(tanggal)'
            : 'DATE(tanggal)';
    }

    private function monthItem(int $year, int $month, Collection $counts): array
    {
        $monthNames = [
            1 => ['Januari', 'Jan'],
            2 => ['Februari', 'Feb'],
            3 => ['Maret', 'Mar'],
            4 => ['April', 'Apr'],
            5 => ['Mei', 'Mei'],
            6 => ['Juni', 'Jun'],
            7 => ['Juli', 'Jul'],
            8 => ['Agustus', 'Agu'],
            9 => ['September', 'Sep'],
            10 => ['Oktober', 'Okt'],
            11 => ['November', 'Nov'],
            12 => ['Desember', 'Des'],
        ];
        $key = sprintf('%04d-%02d', $year, $month);

        return [
            'label' => $monthNames[$month][0],
            'short_label' => $monthNames[$month][1],
            'month_key' => $key,
            'value' => (int) ($counts[$key] ?? 0),
        ];
    }

    private function loketActivity(Carbon $today): Collection
    {
        $counts = $this->completedByLoket($today);

        return Loket::query()
            ->orderBy('nomor')
            ->get()
            ->map(function (Loket $loket) use ($counts) {
                return [
                    'id' => $loket->id,
                    'label' => $loket->nama,
                    'name' => $loket->jenisLabel(),
                    'value' => (int) ($counts[$loket->id] ?? 0),
                ];
            });
    }

    private function completedByLoket(Carbon $today): Collection
    {
        return Antrian::query()
            ->whereDate('tanggal', $today)
            ->where('status', Antrian::SELESAI)
            ->whereNotNull('loket_id')
            ->select('loket_id', DB::raw('COUNT(*) as total'))
            ->groupBy('loket_id')
            ->pluck('total', 'loket_id');
    }
}
