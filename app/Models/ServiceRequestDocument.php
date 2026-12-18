<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ServiceRequestDocument extends Model
{
    protected $fillable = [
        'uuid',
        'service_request_id',
        'service_request_step_id',
        'service_request_activity_id',
        'uploaded_by',
        'name',
        'path',
        'external_url',
        'extension',
        'size',
        'downloadable',
    ];

    protected $casts = [
        'downloadable' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $document) {
            $document->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(ServiceRequestStep::class, 'service_request_step_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(ServiceRequestActivity::class, 'service_request_activity_id');
    }

    public function getDownloadUrlAttribute(): ?string
    {
        if ($this->external_url) {
            return $this->external_url;
        }

        return $this->path ? asset('storage/'.$this->path) : null;
    }
}
