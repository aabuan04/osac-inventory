<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Validation\ValidationException;

// The system start date: the day the system takes over from Excel.
// Empty means no rule. New inventory transactions before it are refused. Existing records remain unchanged.
class SystemStart
{
    const KEY = 'system_start_date';
    const MESSAGE = 'Dated before the system start date. Keep it in Excel.';

    public static function date()
    {
        return AppSetting::read(self::KEY);
    }

    public static function isBefore($date)
    {
        $start = self::date();

        return $start !== null && $date && substr((string) $date, 0, 10) < $start;
    }

    // Refuse a receiving, sale, pull out or adjustment dated before the start date
    public static function guard($field, $date)
    {
        if (self::isBefore($date)) {
            throw ValidationException::withMessages([$field => self::MESSAGE]);
        }
    }
}
