@extends('layouts.app')
@section('title', 'QR code: ' . ($link->title ?: $link->short_code))
@section('page-title', 'QR code')

@section('content')
<div class="grid max-w-5xl items-start gap-5 lg:grid-cols-[20rem_1fr]">
    <x-app.card class="flex flex-col items-center gap-4 text-center">
        @if($qrCode && Storage::disk('local')->exists($qrCode->file_path))
            <div class="rounded-3xl bg-white p-4 shadow-sm">
                <img src="data:image/{{ $qrCode->format === 'svg' ? 'svg+xml' : $qrCode->format }};base64,{{ base64_encode(Storage::disk('local')->get($qrCode->file_path)) }}"
                     class="size-48 object-contain" alt="QR code for {{ $link->short_url }}">
            </div>
            <p class="text-sm text-muted">Made {{ $qrCode->updated_at->diffForHumans() }}</p>
            <x-app.button icon="download" :href="route('app.qrcodes.download', $link->ulid)">Download</x-app.button>
        @else
            <div class="flex size-56 flex-col items-center justify-center gap-2 rounded-3xl border border-dashed border-accent-soft bg-white/40 text-muted">
                <x-ui.icon name="qr_code_2" class="!text-5xl" />
                <p class="text-sm">Not created yet</p>
            </div>
        @endif
        <a href="{{ route('app.links.show', $link->ulid) }}" class="max-w-full truncate text-sm font-medium text-accent hover:underline">{{ $link->short_url }}</a>
    </x-app.card>

    <x-app.card title="Customise" icon="palette">
        <form method="POST" action="{{ route('app.qrcodes.generate', $link->ulid) }}" class="space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['foreground_color' => ['Code colour', '#000000'], 'background_color' => ['Background colour', '#ffffff']] as $field => [$label, $default])
                    @php $colour = old($field, $qrCode?->$field ?? $default); @endphp
                    <x-app.field :label="$label" :name="$field">
                        <div class="field flex items-center gap-3" x-data="{ colour: @js($colour) }">
                            <input type="color" name="{{ $field }}" id="{{ $field }}" x-model="colour" value="{{ $colour }}" class="size-7 shrink-0 cursor-pointer rounded-lg border-0 bg-transparent p-0">
                            <span class="font-mono text-sm uppercase text-body" x-text="colour">{{ $colour }}</span>
                        </div>
                    </x-app.field>
                @endforeach

                <x-app.field label="Size" name="size">
                    <select name="size" id="size" class="field">
                        @foreach([200, 300, 400, 500, 600] as $size)
                            <option value="{{ $size }}" @selected(old('size', $qrCode?->size ?? 300) == $size)>{{ $size }} × {{ $size }} px</option>
                        @endforeach
                    </select>
                </x-app.field>
                <x-app.field label="File type" name="format">
                    <select name="format" id="format" class="field">
                        @foreach($canMakePng ? ['png' => 'PNG', 'svg' => 'SVG'] : ['svg' => 'SVG'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('format', $qrCode?->format ?? 'png') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-app.field>
            </div>

            @if($canMakePng)
                <x-app.field label="Logo URL" name="logo_url" hint="Optional. Shown in the middle of PNG codes.">
                    <input type="url" name="logo_url" id="logo_url" value="{{ old('logo_url', $qrCode?->logo_url) }}" placeholder="https://example.com/logo.png" class="field">
                </x-app.field>
            @endif

            <div class="flex justify-end pt-2">
                <x-app.button type="submit" arrow>{{ $qrCode ? 'Update QR code' : 'Create QR code' }}</x-app.button>
            </div>
        </form>
    </x-app.card>
</div>
@endsection
