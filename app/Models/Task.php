<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EvidenceType;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use Carbon\CarbonInterface;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'manpower_id',
        'location_id',
        'asset_id',
        'fixed_schedule_id',
        'created_by',
        'title',
        'description',
        'schedule_type',
        'status',
        'scheduled_date',
        'scheduled_start_time',
        'estimated_minutes',
        'started_at',
        'start_latitude',
        'start_longitude',
        'start_qr_verified',
        'start_qr_scanned_at',
        'target_finish_at',
        'warning_notified_at',
        'overdue_notified_at',
        'completed_at',
        'submitted_at',
        'submit_latitude',
        'submit_longitude',
        'qr_verified_at',
        'qr_verified_payload',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule_type' => TaskScheduleType::class,
            'status' => TaskStatus::class,
            'scheduled_date' => 'date',
            'estimated_minutes' => 'integer',
            'started_at' => 'datetime',
            'start_latitude' => 'float',
            'start_longitude' => 'float',
            'start_qr_verified' => 'boolean',
            'start_qr_scanned_at' => 'datetime',
            'target_finish_at' => 'datetime',
            'warning_notified_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
            'completed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'submit_latitude' => 'float',
            'submit_longitude' => 'float',
            'qr_verified_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Manpower, $this>
     */
    public function manpower(): BelongsTo
    {
        return $this->belongsTo(Manpower::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<FixedSchedule, $this>
     */
    public function fixedSchedule(): BelongsTo
    {
        return $this->belongsTo(FixedSchedule::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<TaskEvidence, $this>
     */
    public function evidences(): HasMany
    {
        return $this->hasMany(TaskEvidence::class);
    }

    /**
     * @return HasMany<TaskEvidence, $this>
     */
    public function beforeEvidences(): HasMany
    {
        return $this->hasMany(TaskEvidence::class)
            ->where('type', EvidenceType::Before->value)
            ->orderBy('id');
    }

    /**
     * @return HasMany<TaskEvidence, $this>
     */
    public function afterEvidences(): HasMany
    {
        return $this->hasMany(TaskEvidence::class)
            ->where('type', EvidenceType::After->value)
            ->orderBy('id');
    }

    /**
     * @return HasMany<TaskChecklist, $this>
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(TaskChecklist::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<TaskMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(TaskMaterial::class)
            ->orderBy('id');
    }

    public function totalMaterialCost(): int
    {
        if ($this->relationLoaded('materials')) {
            return (int) $this->materials->sum('total_cost');
        }

        return (int) $this->materials()->sum('total_cost');
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::Pending->value);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeInProgress(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::InProgress->value);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::Completed->value);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeWaitingApproval(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::WaitingApproval->value);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeRevision(Builder $query): Builder
    {
        return $query->where('status', TaskStatus::Revision->value);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeForDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->whereDate('scheduled_date', $dateString);
    }

    public function isOverdue(?CarbonInterface $referenceTime = null): bool
    {
        if ($this->status !== TaskStatus::InProgress || $this->target_finish_at === null) {
            return false;
        }

        $now = $referenceTime ?? now();

        return $now->greaterThan($this->target_finish_at);
    }

    public function actualDurationMinutes(): ?int
    {
        if ($this->started_at === null) {
            return null;
        }

        $endTime = $this->submitted_at ?? $this->completed_at;

        if ($endTime === null) {
            return null;
        }

        return (int) $this->started_at->diffInMinutes($endTime);
    }
}
