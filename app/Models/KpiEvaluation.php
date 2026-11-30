<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiEvaluation extends Model
{
    protected $table = 'TB_T_KPI_EVALUATIONS';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'evaluator_id',
        'period_month',
        'base_score',
        'appreciation_pts',
        'total_score',
        'objection_status',
        'major_violation',
        'status',
        'objection_deadline',
    ];

    protected function casts(): array
    {
        return [
            'base_score' => 'decimal:2',
            'appreciation_pts' => 'decimal:2',
            'total_score' => 'decimal:2',
            'major_violation' => 'boolean',
            'objection_deadline' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}
