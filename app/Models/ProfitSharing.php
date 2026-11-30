<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitSharing extends Model
{
    protected $table = 'TB_T_PROFIT_SHARING';

    public $timestamps = false;

    protected $fillable = [
        'period_month',
        'total_revenue',
        'total_cash_expense',
        'cash_profit',
        'owner_share_80',
        'manager_share_20',
        'status',
        'approved_by',
        'bap_date',
        'bap_file',
        'journal_id',
    ];

    protected function casts(): array
    {
        return [
            'total_revenue' => 'decimal:2',
            'total_cash_expense' => 'decimal:2',
            'cash_profit' => 'decimal:2',
            'owner_share_80' => 'decimal:2',
            'manager_share_20' => 'decimal:2',
            'bap_date' => 'date',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }
}
