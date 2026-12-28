<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;

/**
 * The Claude apps that super admins connected to this site.
 *
 * A connection has one access token that is replaced every hour, so its newest token stands for it.
 */
class ClaudeConnectionService
{
    /** @return Collection<int, Token> */
    public function active(): Collection
    {
        // Passport cannot load "user" along with the tokens.
        return $this->query()->with('client')->latest()->get();
    }

    public function find(string $tokenId): Token
    {
        return $this->query()->findOrFail($tokenId);
    }

    /** Ends every sign-in that this app has for this person. */
    public function disconnect(Token $connection): void
    {
        $this->revoke($connection->user_id, $connection->client_id);
    }

    public function disconnectUser(User $user): void
    {
        $this->revoke($user->id);
    }

    /** Anyone can register an app, so those that nobody ever connected are removed. */
    public function deleteUnusedClients(): void
    {
        Passport::client()->newQuery()
            ->where('created_at', '<', now()->subDays(30))
            ->whereDoesntHave('tokens')
            ->delete();
    }

    /** Tokens that work, or that Claude can still renew. */
    private function query(): Builder
    {
        return Passport::token()->newQuery()
            ->where('revoked', false)
            ->whereHas('refreshToken', fn ($query) => $query->where('revoked', false)->where('expires_at', '>', now()));
    }

    private function revoke(int $userId, ?string $clientId = null): void
    {
        $mine = fn ($query) => $query->where('user_id', $userId)->when($clientId, fn ($q) => $q->where('client_id', $clientId));

        // Also a sign-in that was approved but not picked up yet.
        $mine(Passport::authCode()->newQuery())->update(['revoked' => true]);
        Passport::refreshToken()->newQuery()
            ->whereIn('access_token_id', $mine(Passport::token()->newQuery())->select('id'))
            ->update(['revoked' => true]);
        $mine(Passport::token()->newQuery())->update(['revoked' => true]);
    }
}
