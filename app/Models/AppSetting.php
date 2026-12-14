<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

// Simple key/value settings (for example the system start date)
class AppSetting extends Model
{
    protected $guarded = [];

    public static function read($key)
    {
        if (!Schema::hasTable('app_settings')) {
            return null;
        }

        $value = static::where('key', $key)->value('value');

        return $value !== null && $value !== '' ? $value : null;
    }
}
