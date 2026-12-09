<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SentryProject extends Model
{
    protected $table = 'sentry_projects';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
        'multi_division_mode',
        'github_repo',
        'protected_files',
        'obsidian_github_repo',
        'obsidian_branch',
        'obsidian_root_path',
        'master_tables',
        'available_dev_roles',
        'mentor_user_id',
    ];

    protected function casts(): array
    {
        return [
            'multi_division_mode' => 'boolean',
            'protected_files' => 'array',
            'master_tables' => 'array',
            'available_dev_roles' => 'array',
        ];
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(SentryUser::class, 'mentor_user_id');
    }

    public function divisions(): HasMany
    {
        return $this->hasMany(SentryDivision::class, 'project_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SentryProjectMembership::class, 'project_id');
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(SentrySprint::class, 'project_id')->orderBy('week_number');
    }

    public function useCases(): HasMany
    {
        return $this->hasMany(SentryUseCase::class, 'project_id');
    }

    public function apiContracts(): HasMany
    {
        return $this->hasMany(SentryApiContract::class, 'project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(SentryTask::class, 'project_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SentryHistory::class, 'project_id')->latest('id');
    }
}
