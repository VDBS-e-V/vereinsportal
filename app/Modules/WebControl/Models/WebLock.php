<?php

namespace App\Modules\WebControl\Models;

use App\Modules\Access\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eine Sperre: kind = area (Bereichswert, z. B. "vorstand"), page (Routenmuster der Seite, z. B. "seminars.*") oder
 * role (Rollenschlüssel, z. B. "team"). Die Administration ist von Bereichs- und Seitensperren nie betroffen und kann nicht
 * gesperrt werden.
 */
class WebLock extends Model
{
    public const KIND_AREA = 'area';

    public const KIND_PAGE = 'page';

    public const KIND_ROLE = 'role';

    protected $table = 'web_locks';

    protected $fillable = ['kind', 'key', 'locked_by'];

    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
}
