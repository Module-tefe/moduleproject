<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentryTask extends Model
{
    protected $table = 'sentry_tasks';

    protected $fillable = [
        'project_id',
        'division_id',
        'use_case_id',
        'api_contract_id',
        'sprint_id',
        'assignee_user_id',
        'title',
        'type',
        'endpoint_method',
        'endpoint_route',
        'role_hint',
        'status',
        'blocker_note',
        'github_pr_url',
        'pr_number',
        'pr_summary',
        'division_verified_by_user_id',
        'division_verified_at',
        'integrity_check',
        'is_custom_for_division',
        'last_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'integrity_check' => 'array',
            'is_custom_for_division' => 'boolean',
            'division_verified_at' => 'datetime',
            'last_updated_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(SentryDivision::class, 'division_id');
    }

    public function useCase(): BelongsTo
    {
        return $this->belongsTo(SentryUseCase::class, 'use_case_id');
    }

    public function apiContract(): BelongsTo
    {
        return $this->belongsTo(SentryApiContract::class, 'api_contract_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(SentryUser::class, 'assignee_user_id');
    }

    public function divisionVerifier(): BelongsTo
    {
        return $this->belongsTo(SentryUser::class, 'division_verified_by_user_id');
    }

    public function isStale(): bool
    {
        if ($this->status !== 'IN_PROGRESS' || ! $this->last_updated_at) {
            return false;
        }

        return $this->last_updated_at->diffInHours(now()) >= 48;
    }
}
