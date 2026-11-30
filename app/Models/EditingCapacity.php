<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EditingCapacity extends Model
{
    protected $table = 'TB_M_EDITING_CAPACITIES';

    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'date_key',
        'target_date',
        'capacity',
        'note',
        'updated_by',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'updated_at' => 'datetime',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
