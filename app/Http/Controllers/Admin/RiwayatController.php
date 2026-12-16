<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loket;
use App\Models\RiwayatAntrian;
use Dompdf\Dompdf;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.riwayat.index', $this->viewData($request));
    }

    public function pdf(Request $request)
    {
        $html = view('pdf.laporan', $this->viewData($request, false))->render();

        if (! class_exists(Dompdf::class)) {
            return response($html);
        }

        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename=riwayat-antrian.pdf',
        ]);
    }

    public function excel(Request $request)
    {
        $html = view('excel.laporan', $this->viewData($request, false))->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=riwayat-antrian.xls',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function viewData(Request $request, bool $paginate = true): array
    {
        $query = $this->filteredQuery($request)->with('loket');

        return [
            'items' => $paginate
                ? $query->latest()->paginate(15)->withQueryString()
                : $query->latest()->get(),
            'filters' => [
                'tanggal' => $request->input('tanggal'),
                'jenis_loket' => $request->input('jenis_loket', 'semua'),
                'loket_id' => $request->input('loket_id'),
                'status' => $request->input('status', 'semua'),
            ],
            'lokets' => Loket::query()->orderBy('nomor')->get(),
            'jenisLoketOptions' => Loket::jenisOptions(),
        ];
    }

    private function filteredQuery(Request $request)
    {
        return RiwayatAntrian::query()
            ->when($request->filled('tanggal'), fn ($query) => $query->whereDate('tanggal', $request->tanggal))
            ->when($request->filled('jenis_loket') && $request->jenis_loket !== 'semua', fn ($query) => $query->where('jenis_loket', $request->jenis_loket))
            ->when($request->filled('loket_id'), fn ($query) => $query->where('loket_id', $request->loket_id))
            ->when($request->filled('status') && $request->status !== 'semua', fn ($query) => $query->where('status', $request->status));
    }
}
