<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $table = 'TB_T_ATTENDANCES';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'attendance_date',
        'check_in',
        'check_out',
        'sync_source',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
