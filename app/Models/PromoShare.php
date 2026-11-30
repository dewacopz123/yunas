<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoShare extends Model
{
    protected $table = 'TB_T_PROMO_SHARES';

    public const CREATED_AT = 'shared_at';
    public const UPDATED_AT = null;

    protected $fillable = [
        'promo_id',
        'sale_id',
        'phone_number',
        'shared_by',
        'shared_at',
    ];

    protected function casts(): array
    {
        return [
            'shared_at' => 'datetime',
        ];
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }
}
