<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fixed_schedule_id',
    'label',
    'sort_order',
])]
class FixedScheduleChecklist extends Model
{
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
