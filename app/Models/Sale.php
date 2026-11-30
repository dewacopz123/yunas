<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    protected $table = 'TB_T_SALES';

    protected $fillable = [
        'order_code',
        'invoice_number',
        'customer_id',
        'package_id',
        'handled_by',
        'order_source',
        'package_name_snapshot',
        'price_snapshot',
        'session_date',
        'session_time',
        'process_status',
        'edit_selection_status',
        'editing_queued_at',
        'editing_completed_at',
        'drive_link_raw',
        'drive_link_result',
        'discount_amount',
        'additional_fee',
        'total_amount',
        'amount_paid',
        'payment_status',
        'revenue_recognized_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'price_snapshot' => 'decimal:2',
            'session_date' => 'date',
            'editing_queued_at' => 'datetime',
            'editing_completed_at' => 'datetime',
            'discount_amount' => 'decimal:2',
            'additional_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'revenue_recognized_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class, 'sale_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(SaleChecklist::class, 'sale_id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(SaleAddon::class, 'sale_id');
    }

    public function selectedPhotos(): HasMany
    {
        return $this->hasMany(SelectedPhoto::class, 'sale_id');
    }

    public function rescheduleRequest(): HasOne
    {
        return $this->hasOne(RescheduleRequest::class, 'sale_id');
    }
}
