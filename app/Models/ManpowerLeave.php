<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ManpowerLeaveType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManpowerLeave extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'manpower_id',
        'leave_date',
        'type',
        'notes',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leave_date' => 'date',
            'type' => ManpowerLeaveType::class,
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
