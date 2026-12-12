<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentryProjectMembership extends Model
{
    protected $table = 'sentry_project_memberships';

    protected $fillable = [
        'project_id',
        'user_id',
        'division_id',
        'role',
        'can_verify_division',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'can_verify_division' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(SentryUser::class, 'user_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(SentryDivision::class, 'division_id');
    }

    public function needsOnboarding(): bool
    {
        return $this->division_id === null;
    }
}
