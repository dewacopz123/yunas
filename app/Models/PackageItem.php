<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageItem extends Model
{
    protected $table = 'TB_M_PACKAGE_ITEMS';

    public $timestamps = false;

    protected $fillable = [
        'package_id',
        'item_category',
        'item_name',
        'default_qty',
        'print_size_label',
        'note',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
