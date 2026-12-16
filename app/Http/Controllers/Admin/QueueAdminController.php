<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\QueueService;

class QueueAdminController extends Controller
{
    public function reset(QueueService $queueService)
    {
        $count = $queueService->resetToday();

        return back()->with('status', "{$count} antrian aktif hari ini direset.");
    }
}
