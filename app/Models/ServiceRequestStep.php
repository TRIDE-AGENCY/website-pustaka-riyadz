<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequestStep extends Model
{
    protected $fillable = [
        'service_request_id',
        'name',
        'description',
        'status',
        'position',
        'started_at',
        'completed_at',
        'estimated_completion_at',
        'completion_requested_at',
    ];

    protected $casts = [
        'started_at' => 'date',
        'completed_at' => 'date',
        'estimated_completion_at' => 'date',
        'completion_requested_at' => 'datetime',
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ServiceRequestActivity::class)->oldest();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ServiceRequestDocument::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return ServiceRequest::STATUSES[$this->status] ?? $this->status;
    }
}
