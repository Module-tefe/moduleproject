<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentryUseCase extends Model
{
    protected $table = 'sentry_use_cases';

    protected $fillable = [
        'project_id',
        'division_id',
        'code',
        'title',
        'business_goal',
        'figma_url',
        'obsidian_note',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(SentryDivision::class, 'division_id');
    }
}
