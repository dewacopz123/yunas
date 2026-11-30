<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelectedPhoto extends Model
{
    protected $table = 'TB_T_SELECTED_PHOTOS';

    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'sale_id',
        'sale_addon_id',
        'file_url',
        'selection_type',
        'print_size',
        'qty',
        'status',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function saleAddon(): BelongsTo
    {
        return $this->belongsTo(SaleAddon::class, 'sale_addon_id');
    }
}
