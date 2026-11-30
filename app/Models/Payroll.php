<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payroll extends Model
{
    protected $table = 'TB_T_PAYROLLS';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'kpi_id',
        'period_month',
        'base_salary',
        'bonus_a_omzet',
        'bonus_b_kpi',
        'total_payout',
        'paid_date',
        'payment_status',
        'journal_id',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'bonus_a_omzet' => 'decimal:2',
            'bonus_b_kpi' => 'decimal:2',
            'total_payout' => 'decimal:2',
            'paid_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kpiEvaluation(): BelongsTo
    {
        return $this->belongsTo(KpiEvaluation::class, 'kpi_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }
}
