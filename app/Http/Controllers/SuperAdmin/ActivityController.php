<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'area'   => ['nullable', Rule::in(array_keys(ActivityLog::AREAS))],
            'by'     => ['nullable', Rule::in(array_keys(ActivityLog::ACTORS))],
        ]);

        return view('super-admin.activity.index', [
            'entries' => ActivityLog::with(['causer', 'subject'])->adminFilter($filters)->latest('id')->paginate(25)->withQueryString(),
        ]);
    }
}
