<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskStatus;
use Database\Factories\ManpowerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Manpower extends Model
{
    /** @use HasFactory<ManpowerFactory> */
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'name',
        'code',
        'division',
        'phone',
        'telegram_chat_id',
        'avatar_color',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<FixedSchedule, $this>
     */
    public function fixedSchedules(): HasMany
    {
        return $this->hasMany(FixedSchedule::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<ManpowerLeave, $this>
     */
    public function leaves(): HasMany
    {
        return $this->hasMany(ManpowerLeave::class);
    }

    /**
     * @return HasOne<Task, $this>
     */
    public function activeTask(): HasOne
    {
        return $this->hasOne(Task::class)
            ->where('status', TaskStatus::InProgress->value)
            ->latestOfMany('started_at');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function pendingTasks(): HasMany
    {
        return $this->hasMany(Task::class)
            ->where('status', TaskStatus::Pending->value)
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_start_time')
            ->orderBy('id');
    }

    /**
     * @param  Builder<Manpower>  $query
     * @return Builder<Manpower>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
