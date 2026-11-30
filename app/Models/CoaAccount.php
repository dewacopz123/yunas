<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CoaAccount extends Model
{
    use HasFactory;

    protected $table = 'TB_M_COA_ACCOUNTS';

    public $timestamps = false;

    protected $fillable = [
        'account_code',
        'account_name',
        'account_type',
        'normal_balance',
        'usage_note',
    ];
}
