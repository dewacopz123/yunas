<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Additional extends Model
{
    use SoftDeletes;

    protected $table = 'TB_M_ADDITIONALS';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'category',
        'current_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'current_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
