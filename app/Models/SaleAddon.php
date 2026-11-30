<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleAddon extends Model
{
    protected $table = 'TB_T_SALE_ADDONS';

    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'additional_id',
        'item_name_snapshot',
        'qty',
        'unit_price_snapshot',
        'subtotal',
        'request_source',
        'request_status',
        'reviewed_by',
        'reviewed_at',
        'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function additional(): BelongsTo
    {
        return $this->belongsTo(Additional::class, 'additional_id');
    }
}
