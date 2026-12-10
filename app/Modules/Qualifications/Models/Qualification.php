<?php

namespace App\Modules\Qualifications\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Modul: Qualifications (VP-01).
 *
 * Zentrale Qualifikationsliste der Teamenden. Qualifikationen sind weder
 * Rollen noch Inhaltsrechte und schränken für sich allein keinen Zugriff
 * ein (siehe docs/82_QUALIFIKATIONEN.md).
 */
class Qualification extends Model
{
    protected $fillable = [
        'name',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $qualification): void {
            if (blank($qualification->uuid)) {
                $qualification->uuid = (string) Str::uuid();
            }
        });
    }

    /** @return HasMany<QualificationAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(QualificationAssignment::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
