<?php

namespace App\Modules\Qualifications\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modul: Qualifications (VP-01). Zuweisung einer Qualifikation an ein Konto.
 *
 * Wird nie gelöscht, nur durch `revoked_at` beendet (Nachvollziehbarkeit,
 * analog zu RoleAssignment im Modul AccessGovernance).
 */
class QualificationAssignment extends Model
{
    protected $fillable = [
        'user_id',
        'qualification_id',
        'granted_at',
        'granted_by_user_id',
        'revoked_at',
        'revoked_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Qualification, $this> */
    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_user_id');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }
}
