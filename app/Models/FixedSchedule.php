<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ScheduleFrequency;
use Database\Factories\FixedScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FixedSchedule extends Model
{
    /** @use HasFactory<FixedScheduleFactory> */
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'manpower_id',
        'location_id',
        'asset_id',
        'title',
        'description',
        'frequency',
        'day_of_week',
        'day_of_month',
        'week_of_month',
        'month_of_year',
        'start_time',
        'estimated_minutes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => ScheduleFrequency::class,
            'day_of_week' => 'integer',
            'day_of_month' => 'integer',
            'week_of_month' => 'integer',
            'month_of_year' => 'integer',
            'estimated_minutes' => 'integer',
            'is_active' => 'boolean',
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
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<FixedScheduleChecklist, $this>
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(FixedScheduleChecklist::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @param  Builder<FixedSchedule>  $query
     * @return Builder<FixedSchedule>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
