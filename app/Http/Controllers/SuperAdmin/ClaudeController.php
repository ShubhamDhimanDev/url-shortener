<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\ActivityRecorder;
use App\Services\ClaudeConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClaudeController extends Controller
{
    public function __construct(private readonly ClaudeConnectionService $connections) {}

    public function index(): View
    {
        return view('super-admin.claude.index', [
            'connections' => $this->connections->active(),
            'changes'     => ActivityLog::with('causer')->where('event', ActivityLog::CLAUDE)->latest('id')->paginate(25),
        ]);
    }

    public function disconnect(string $connection, ActivityRecorder $activity): RedirectResponse
    {
        $this->connections->disconnect($this->connections->find($connection));
        $activity->record('claude.disconnected', 'Disconnected Claude from this site');

        return back()->with('success', 'Disconnected. Claude can no longer read or change anything here through that connection.');
    }
}
