<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'TB_M_APP_SETTINGS';

    public $timestamps = false;

    protected $fillable = [
        'setting_key',
        'setting_value',
        'updated_by',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('setting_key', $key)->value('setting_value') ?? $default;
    }
}
