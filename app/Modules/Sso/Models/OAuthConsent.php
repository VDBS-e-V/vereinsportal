<?php

namespace App\Modules\Sso\Models;

use Illuminate\Database\Eloquent\Model;

/** Dauerhaft gespeicherte Zustimmung zu den freigegebenen OAuth-Bereichen. */
class OAuthConsent extends Model
{
    protected $fillable = ['user_id', 'client_id', 'scopes', 'granted_at'];

    protected function casts(): array
    {
        return ['scopes' => 'array', 'granted_at' => 'datetime'];
    }
}
