<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ErrorReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErrorController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['all', ...array_keys(ErrorReport::STATUSES)])],
        ]);
        $filters['status'] ??= 'open';

        return view('super-admin.errors.index', [
            'errorReports' => ErrorReport::adminFilter($filters)->latest('last_seen_at')->latest('id')->paginate(25)->withQueryString(),
            'status'       => $filters['status'],
        ]);
    }

    public function show(ErrorReport $error): View
    {
        return view('super-admin.errors.show', ['error' => $error]);
    }

    public function update(Request $request, ErrorReport $error): RedirectResponse
    {
        $solved = $request->validate(['solved' => ['required', 'boolean']])['solved'];
        $error->markSolved((bool) $solved);

        return redirect()->route('super-admin.errors.index')
            ->with('success', $solved ? 'Marked as solved. It opens again by itself if it comes back.' : 'The error is open again.');
    }
}
