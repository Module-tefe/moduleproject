<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SentryDivision extends Model
{
    protected $table = 'sentry_divisions';

    protected $fillable = [
        'project_id',
        'code',
        'name',
        'subweb_name',
        'subweb_domain',
        'database_name',
        'api_prefix',
        'focus',
        'repo_branch',
        'github_repo',
        'extra_protected_files',
        'allowed_files',
    ];

    protected function casts(): array
    {
        return [
            'extra_protected_files' => 'array',
            'allowed_files' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SentryProjectMembership::class, 'division_id');
    }
}
