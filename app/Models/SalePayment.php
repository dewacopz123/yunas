<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalePayment extends Model
{
    protected $table = 'TB_T_SALE_PAYMENTS';

    public $timestamps = false;

    protected $fillable = [
        'sale_id',
        'payment_code',
        'payment_type',
        'payment_method',
        'amount',
        'status',
        'paid_at',
        'gateway_order_id',
        'gateway_token',
        'source',
        'proof_file',
        'recorded_by',
        'voided_at',
        'void_reason',
        'backfill_key',
        'note',
        'journal_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
