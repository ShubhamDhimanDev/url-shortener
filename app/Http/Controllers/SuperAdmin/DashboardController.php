<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\PlatformReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PlatformReportService $report): View
    {
        return view('super-admin.dashboard', $report->dashboard());
    }
}
