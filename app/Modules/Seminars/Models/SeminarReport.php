<?php

namespace App\Modules\Seminars\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Seminarbericht der Seminarleitung nach dem letzten Termin: feste Felder statt freiem Text. */
class SeminarReport extends Model
{
    protected $fillable = ['seminar_id', 'author_user_id', 'course', 'participants_actual', 'incidents', 'recommendations', 'submitted_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'participants_actual' => 'integer'];
    }

    public function seminar(): BelongsTo
    {
        return $this->belongsTo(Seminar::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }
}
