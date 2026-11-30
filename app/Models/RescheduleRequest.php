<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RescheduleRequest extends Model
{
    protected $table = 'TB_T_RESCHEDULE_REQUESTS';

    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'old_schedule_date',
        'old_schedule_time',
        'new_schedule_date',
        'new_schedule_time',
        'reason',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'old_schedule_date' => 'date',
            'new_schedule_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}
