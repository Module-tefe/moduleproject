<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SentryApiContract extends Model
{
    protected $table = 'sentry_api_contracts';

    protected $fillable = [
        'project_id',
        'use_case_id',
        'provider_division_id',
        'consumer_division_ids',
        'name',
        'method',
        'path',
        'auth_type',
        'status',
        'version',
        'request_example',
        'response_success_example',
        'response_error_example',
        'breaking_note',
    ];

    protected function casts(): array
    {
        return [
            'consumer_division_ids' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(SentryProject::class, 'project_id');
    }

    public function useCase(): BelongsTo
    {
        return $this->belongsTo(SentryUseCase::class, 'use_case_id');
    }

    public function providerDivision(): BelongsTo
    {
        return $this->belongsTo(SentryDivision::class, 'provider_division_id');
    }
}
