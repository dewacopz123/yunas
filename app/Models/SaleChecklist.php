<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleChecklist extends Model
{
    protected $table = 'TB_T_SALE_CHECKLISTS';

    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'item_category',
        'item_name',
        'target_qty',
        'is_completed',
        'verified_by',
        'verified_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}
