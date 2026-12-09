<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentryHistory extends Model
{
    protected $table = 'sentry_histories';

    protected $fillable = [
        'project_id',
        'division_id',
        'user_id',
        'task_id',
        'sprint_id',
        'event_type',
        'title',
        'detail',
        'meta',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(SentryDivision::class, 'division_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(SentryUser::class, 'user_id');
    }
}
