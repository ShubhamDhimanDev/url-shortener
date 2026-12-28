<?php

namespace App\Notifications\Teams;

use App\Models\Team;
use App\Models\TeamInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to an invitee when they are invited to join a team.
 * Contains the link to accept with, which is valid for 48 hours.
 *
 * Usage (anonymous notifiable):
 *   Notification::route('mail', $email)->notify(new TeamInviteNotification($team, $role, $acceptUrl));
 *
 * Usage (existing User):
 *   $user->notify(new TeamInviteNotification($team, $role, $acceptUrl));
 */
class TeamInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Team   $team,
        public readonly string $role,
        public readonly string $acceptUrl,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $roleName = ucfirst($this->role);

        return (new MailMessage)
            ->subject("You've been invited to join {$this->team->name} on " . config('app.name'))
            ->greeting("Hi there!")
            ->line("**{$this->team->name}** has invited you to join their team as a **{$roleName}**.")
            ->line('Click the button below to accept the invitation. This link is valid for **' . TeamInvitation::VALID_HOURS . ' hours**.')
            ->action('Accept Invitation', $this->acceptUrl)
            ->line('If you did not expect this invitation, you can safely ignore this email.')
            ->salutation('The ' . config('app.name') . ' Team');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'         => 'team_invite',
            'team_id'      => $this->team->id,
            'team_name'    => $this->team->name,
            'role'         => $this->role,
        ];
    }
}
