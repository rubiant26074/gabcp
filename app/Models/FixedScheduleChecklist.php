<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FixedScheduleChecklist extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'fixed_schedule_id',
        'label',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<FixedSchedule, $this>
     */
    public function fixedSchedule(): BelongsTo
    {
        return $this->belongsTo(FixedSchedule::class);
    }
}
