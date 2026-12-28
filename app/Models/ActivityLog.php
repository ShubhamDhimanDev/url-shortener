<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    /** A change that Claude made for a super admin. */
    public const CLAUDE = 'claude';

    public const UPDATED_AT = null;

    protected $fillable = ['causer_type', 'causer_id', 'event', 'description', 'properties'];

    protected $casts = ['properties' => 'array'];

    public function causer(): MorphTo
    {
        return $this->morphTo();
    }
}
