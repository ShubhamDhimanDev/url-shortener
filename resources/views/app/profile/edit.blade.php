@extends('layouts.app')
@section('title', 'Profile')
@section('page-title', 'Profile')

@section('content')
<div class="max-w-3xl space-y-5">
    <x-app.card title="Account details">
        <form method="POST" action="{{ route('app.profile.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf @method('PUT')
            <div class="flex items-center gap-4">
                <x-app.user-avatar :user="$user" class="!size-16 !text-xl" />
                <x-app.field label="Photo" name="avatar" class="min-w-0 flex-1" hint="JPG, PNG, GIF or WebP, up to 2 MB.">
                    <input type="file" name="avatar" id="avatar" accept="image/jpeg,image/png,image/gif,image/webp"
                           class="block w-full text-sm text-muted file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-white file:px-4 file:py-2 file:text-sm file:font-medium file:text-ink file:shadow-sm">
                </x-app.field>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-app.field label="Name" name="name" required>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" autocomplete="name" required class="field">
                </x-app.field>
                <x-app.field label="Email" name="email" required>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" autocomplete="email" required class="field">
                </x-app.field>
                <x-app.field label="Timezone" name="timezone">
                    <select name="timezone" id="timezone" class="field">
                        @foreach(\DateTimeZone::listIdentifiers() as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </x-app.field>
                <x-app.field label="Language" name="locale">
                    <select name="locale" id="locale" class="field">
                        <option value="en" @selected(old('locale', $user->locale) === 'en')>English</option>
                        <option value="hi" @selected(old('locale', $user->locale) === 'hi')>Hindi</option>
                    </select>
                </x-app.field>
            </div>
            <div class="flex justify-end"><x-app.button type="submit">Save changes</x-app.button></div>
        </form>
    </x-app.card>

    <x-app.card title="Account type">
        <div class="flex flex-wrap items-center justify-between gap-4">
            @if($ownedTeams->isEmpty())
                <div class="max-w-md text-sm">
                    <p class="font-medium text-ink">Individual</p>
                    <p class="mt-1 text-muted">Upgrade to a team to work on links together with other people. You keep this account.</p>
                </div>
                <x-app.button :href="route('app.teams.create')" arrow>Upgrade to a team</x-app.button>
            @else
                <div class="max-w-md text-sm">
                    <p class="font-medium text-ink">Team</p>
                    <p class="mt-1 wrap-anywhere text-muted">You own {{ $ownedTeams->pluck('name')->join(', ', ' and ') }}.</p>
                </div>
                <x-app.button variant="secondary" :href="route('app.teams.index')">Manage teams</x-app.button>
            @endif
        </div>
    </x-app.card>

    <x-app.card title="Password">
        <form method="POST" action="{{ route('app.profile.password') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-app.field label="Current password" name="current_password" required>
                <input type="password" name="current_password" id="current_password" autocomplete="current-password" required class="field">
            </x-app.field>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-app.field label="New password" name="password" hint="At least 8 characters." required>
                    <input type="password" name="password" id="password" autocomplete="new-password" minlength="8" required class="field">
                </x-app.field>
                <x-app.field label="Repeat new password" name="password_confirmation" required>
                    <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required class="field">
                </x-app.field>
            </div>
            <div class="flex justify-end"><x-app.button type="submit">Update password</x-app.button></div>
        </form>
    </x-app.card>

    <x-app.card title="Delete account">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="max-w-md text-sm text-muted">You will lose access to your account and your links. This can't be undone.</p>
            <x-app.button variant="danger" onclick="document.getElementById('delete-account').showModal()">Delete account</x-app.button>
        </div>
    </x-app.card>
</div>

<dialog id="delete-account" aria-labelledby="delete-account-title" class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-3xl border border-white bg-[#f4f4fb] p-6 shadow-2xl backdrop:bg-ink/40 backdrop:backdrop-blur-sm">
    <h2 id="delete-account-title" class="text-lg font-semibold text-ink">Delete your account?</h2>
    <p class="mt-1 text-sm text-muted">Enter your password to confirm.</p>
    <form method="POST" action="{{ route('app.profile.destroy') }}" class="mt-5 space-y-5">
        @csrf @method('DELETE')
        <div>
            <label for="delete_password" class="field-label">Password</label>
            <input type="password" name="password" id="delete_password" autocomplete="current-password" required class="field">
        </div>
        <div class="flex justify-end gap-2">
            <x-app.button variant="secondary" onclick="this.closest('dialog').close()">Cancel</x-app.button>
            <x-app.button type="submit" variant="danger-solid">Delete account</x-app.button>
        </div>
    </form>
</dialog>
@endsection
