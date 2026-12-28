<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\Users\CreateUserAction;
use App\Actions\Users\UpdateUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreUserRequest;
use App\Http\Requests\SuperAdmin\UpdateUserRequest;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['roles', 'subscription.plan'])
            ->withTrashed()
            ->adminFilter($request->all());

        $users = $query->latest()->paginate(25)->withQueryString();
        $plans = Plan::active()->orderBy('name')->get();
        $roles = Role::all();

        return view('super-admin.users.index', compact('users', 'plans', 'roles'));
    }

    public function show(User $user): View
    {
        $user->loadMissing([
            'roles',
            'subscription.plan',
            'links' => fn ($q) => $q->latest()->limit(10),
            'invoices' => fn ($q) => $q->latest()->limit(5),
            'teams',
        ]);

        return view('super-admin.users.show', compact('user'));
    }

    public function create(): View
    {
        $plans = Plan::active()->orderBy('name')->get();
        $roles = Role::all();

        return view('super-admin.users.create', compact('plans', 'roles'));
    }

    public function store(StoreUserRequest $request, CreateUserAction $createUser): RedirectResponse
    {
        $user = $createUser->execute($request->validated());

        return redirect()
            ->route('super-admin.users.show', $user)
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        $user->loadMissing(['roles', 'subscription.plan']);
        $plans = Plan::active()->orderBy('name')->get();
        $roles = Role::all();

        return view('super-admin.users.edit', compact('user', 'plans', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $updateUser): RedirectResponse
    {
        $updateUser->execute($user, $request->validated());

        return redirect()
            ->route('super-admin.users.show', $user)
            ->with('success', 'User updated successfully.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "User {$status} successfully.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->deleteAsAdmin();

        return redirect()
            ->route('super-admin.users.index')
            ->with('success', 'User soft-deleted successfully.');
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();

        return back()->with('success', 'User restored successfully.');
    }
}
