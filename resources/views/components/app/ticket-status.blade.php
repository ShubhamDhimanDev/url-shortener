@props(['ticket'])

@switch($ticket->status)
    @case('open')<x-app.badge tone="amber" icon="schedule">Waiting for us</x-app.badge>@break
    @case('answered')<x-app.badge tone="violet" icon="info">Answered</x-app.badge>@break
    @default<x-app.badge tone="green" icon="check">Closed</x-app.badge>
@endswitch
