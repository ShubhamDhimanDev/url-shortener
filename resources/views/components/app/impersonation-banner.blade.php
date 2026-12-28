@if (session()->has('impersonator_id') && auth()->check())
    <div class="relative z-50 flex flex-wrap items-center justify-between gap-2 bg-amber-300 px-4 py-2 text-sm font-medium text-ink sm:px-6" role="status">
        <span class="min-w-0 wrap-anywhere">You are viewing the account of <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).</span>
        <form method="POST" action="{{ route('super-admin.impersonate.stop') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="cursor-pointer rounded-full bg-ink px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Stop impersonating</button>
        </form>
    </div>
@endif
