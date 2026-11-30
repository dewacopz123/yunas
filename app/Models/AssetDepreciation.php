<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciation extends Model
{
    protected $table = 'TB_T_ASSET_DEPRECIATIONS';

    public $timestamps = false;

    protected $fillable = [
        'asset_id',
        'journal_id',
        'period_month',
        'depreciation_amount',
        'accumulated_amount',
        'book_value',
    ];

    protected function casts(): array
    {
        return [
            'depreciation_amount' => 'decimal:2',
            'accumulated_amount' => 'decimal:2',
            'book_value' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }
}
