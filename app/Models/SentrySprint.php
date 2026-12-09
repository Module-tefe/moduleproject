<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentrySprint extends Model
{
    protected $table = 'sentry_sprints';

    protected $fillable = [
        'project_id',
        'week_number',
        'title',
        'mode',
        'status',
        'date_label',
        'mentor_note',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }
}
