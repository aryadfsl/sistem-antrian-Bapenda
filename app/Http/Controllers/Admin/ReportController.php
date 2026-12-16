<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return app(RiwayatController::class)->index($request);
    }

    public function pdf(Request $request)
    {
        return app(RiwayatController::class)->pdf($request);
    }

    public function excel(Request $request)
    {
        return app(RiwayatController::class)->excel($request);
    }
}
