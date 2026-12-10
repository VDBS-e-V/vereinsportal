<?php

namespace App\Modules\Sso\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Dauerhaft gespeicherte Zustimmung zu den freigegebenen OAuth-Bereichen.
 *
 * @property string $client_id
 * @property list<string>|null $scopes
 * @property Carbon $granted_at
 */
class OAuthConsent extends Model
{
    protected $table = 'oauth_consents';

    protected $fillable = ['user_id', 'client_id', 'scopes', 'granted_at'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'granted_at' => 'datetime'];
    }
}
