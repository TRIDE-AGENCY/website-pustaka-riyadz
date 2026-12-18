<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ServiceRequest extends Model
{
    use HasFactory;

    public const STATUSES = [
        'pending' => 'Menunggu',
        'in_review' => 'Sedang Diproses',
        'revision' => 'Revisi',
        'completed' => 'Selesai',
        'rejected' => 'Ditolak',
    ];

    public const ADMIN_TRANSITIONS = [
        'pending' => ['pending', 'in_review', 'revision', 'rejected', 'completed'],
        'in_review' => ['in_review', 'revision', 'rejected', 'completed'],
        'revision' => ['revision'],
        'rejected' => ['rejected'],
        'completed' => ['completed'],
    ];

    protected $fillable = [
        'user_id',
        'service_id',
        'service_package_id',
        'manuscript_category_id',
        'request_number',
        'title',
        'slug',
        'service_name',
        'package_name',
        'package_price',
        'payment_proof_path',
        'payment_proof_name',
        'payment_amount',
        'payment_bank_name',
        'payment_account_name',
        'payment_account_number',
        'current_stage',
        'progress',
        'status',
        'last_activity_at',
        'completed_at',
    ];

    protected $casts = [
        'progress' => 'integer',
        'last_activity_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function manuscriptCategory(): BelongsTo
    {
        return $this->belongsTo(ManuscriptCategory::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ServiceRequestStep::class)->orderBy('position');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ServiceRequestDocument::class)->latest();
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ServiceNotification::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ServiceRequestActivity::class)->oldest();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return [
            'pending' => 'bg-myprimary-light text-myprimary',
            'in_review' => 'bg-myinfo-light text-myinfo',
            'revision' => 'bg-mydanger-light text-mydanger',
            'completed' => 'bg-mysuccess-light text-mysuccess',
            'rejected' => 'bg-mydanger-light text-mydanger',
        ][$this->status] ?? 'badge-light-secondary';
    }

    public static function nextRequestNumber(): string
    {
        $code = strtoupper(trim((string) config('service_requests.number_prefix', 'PUSRI'), " -\t\n\r\0\x0B"));
        $code = $code !== '' ? $code : 'PUSRI';
        $prefix = $code.'-'.now()->format('Ymd').'-';
        $lastNumber = static::where('request_number', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $lastNumber, 4, '0', STR_PAD_LEFT);
    }

    public function currentStepPosition(): int
    {
        $steps = $this->relationLoaded('steps') ? $this->steps : $this->steps()->get();
        $currentStep = $steps->firstWhere('name', $this->current_stage);

        if ($currentStep) {
            return (int) $currentStep->position;
        }

        return (int) ($steps
            ->whereIn('status', ['in_review', 'revision', 'rejected', 'completed'])
            ->max('position') ?: 1);
    }

    public static function progressForCompletedSteps(int $completedSteps, int $totalSteps): int
    {
        return $totalSteps > 0
            ? min(100, (int) round(($completedSteps / $totalSteps) * 100))
            : 0;
    }

    public function availableAdminStatuses(): array
    {
        return collect(self::ADMIN_TRANSITIONS[$this->status] ?? [$this->status])
            ->mapWithKeys(fn (string $status) => [$status => self::STATUSES[$status]])
            ->all();
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'pengajuan';
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
