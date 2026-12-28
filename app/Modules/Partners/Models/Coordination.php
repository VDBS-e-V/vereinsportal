<?php

namespace App\Modules\Partners\Models;

use App\Modules\Access\Models\User;
use Database\Factories\CoordinationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Koordination als Team, das fest an Schulen gebunden ist. Eine Schule gehört zu genau einer Koordination, eine Koordination betreut mehrere Schulen. */
#[UseFactory(CoordinationFactory::class)]
class Coordination extends Model
{
    /** @use HasFactory<CoordinationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'email'];

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'coordination_user');
    }

    /** @return HasMany<Partner, $this> */
    public function partners(): HasMany
    {
        return $this->hasMany(Partner::class);
    }
}
