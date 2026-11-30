<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Expense extends Model
{
    protected $table = 'TB_T_EXPENSES';

    public $timestamps = false;

    protected $fillable = [
        'expense_code',
        'recorded_by',
        'verified_by',
        'expense_date',
        'category',
        'description',
        'input_source',
        'total_amount',
        'amount_paid',
        'payment_status',
        'receipt_file',
        'is_verified',
        'journal_id',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'datetime',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'is_verified' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ExpenseItem::class, 'expense_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
