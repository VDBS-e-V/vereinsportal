<?php

namespace App\Modules\Sso\Services;

use App\Modules\Access\Models\User;
use App\Modules\Sso\Models\OAuthConsent;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

final class OAuthConsents
{
    public function __construct(private readonly OAuthClients $clients) {}

    /** @param  list<string> $scopes */
    public function covers(Authenticatable $user, string $clientId, array $scopes): bool
    {
        $consent = OAuthConsent::query()->where('user_id', $user->getAuthIdentifier())->where('client_id', $clientId)->first();

        return $consent !== null && array_diff($scopes, (array) $consent->scopes) === [];
    }

    /** @param  list<string> $scopes */
    public function grant(int|string $userId, string $clientId, array $scopes): void
    {
        DB::transaction(function () use ($userId, $clientId, $scopes): void {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $consent = OAuthConsent::query()->firstOrNew(['user_id' => $userId, 'client_id' => $clientId]);
            $consent->scopes = array_values(array_unique([...(array) $consent->scopes, ...$scopes]));
            $consent->granted_at = now();
            $consent->save();
        });
    }

    public function withdraw(User $user, string $clientId): void
    {
        DB::transaction(function () use ($user, $clientId): void {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            OAuthConsent::query()->where('user_id', $user->getKey())->where('client_id', $clientId)->delete();
            DB::table('oauth_auth_codes')->where('user_id', $user->getKey())->where('client_id', $clientId)->update(['revoked' => true]);
            $this->clients->revokeUserTokens($user, $clientId);
        });
    }

    /** @return list<array<string, mixed>> */
    public function applications(User $user): array
    {
        $apps = [];

        foreach ($this->clients->connectedApps($user) as $app) {
            $apps[$app['id']] = $app;
        }

        foreach (OAuthConsent::query()->where('user_id', $user->getKey())->get() as $consent) {
            $client = $this->clients->find((string) $consent->client_id);

            if ($client === null) {
                continue;
            }

            $id = (string) $client->getKey();
            $apps[$id] = ['id' => $id, 'name' => (string) $client->name, 'description' => $this->clients->settings($client)->description, 'since' => $consent->granted_at, 'scopes' => (array) $consent->scopes];
        }

        return array_values($apps);
    }
}
