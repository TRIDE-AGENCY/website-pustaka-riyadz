<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequestActivity extends Model
{
    protected $fillable = [
        'service_request_id',
        'service_request_step_id',
        'user_id',
        'type',
        'message',
        'previous_status',
        'new_status',
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(ServiceRequestStep::class, 'service_request_step_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ServiceRequestDocument::class, 'service_request_activity_id');
    }
}
