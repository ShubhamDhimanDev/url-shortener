<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\PlatformReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request, PlatformReportService $report): View
    {
        return view('super-admin.analytics.index', $report->analytics($request->input('from'), $request->input('to')));
    }
}
