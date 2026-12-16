<?php

namespace App\Services;

use App\Models\AppSetting;

class DepartmentCatalog
{
    const KEY = 'da_departments';

    const NONE = 'None (Non-DA Customer)';

    public static function defaults()
    {
        return [
            self::NONE,
            'Office of the Regional Executive Director (ORED)',
            'Office of the Regional Technical Director for Operations',
            'Office of the Regional Technical Director for Research and Regulations',
            'Agribusiness and Marketing Assistance Division (AMAD)',
            'Administrative and Finance Division (AFD)',
            'Field Operations Division (FOD)',
            'Planning, Monitoring and Evaluation Division (PMED)',
            'Regional Agricultural Engineering Division (RAED)',
            'Research Division',
            'Regulatory Division',
            'Integrated Laboratories Division (ILD)',
            'Regional Agriculture and Fisheries Information Section (RAFIS)',
            'Interim Agricultural Cooperative Enterprise Development Division (IACEDD)',
            'Ilocos Norte Research and Experiment Center (INREC) - Batac',
            'Ilocos Norte Research and Experiment Center (INREC) - Dingras',
            'Ilocos Sur Research Center (ISREC)',
            'Ilocos Integrated Agricultural Research Center (ILIARC)',
            'Pangasinan Research and Experiment Center (PREC) - Sta. Barbara',
            'Pangasinan Research and Experiment Center (PREC) - Sual',
            'Regional Soils Laboratory (RSL)',
            'Regional Feed Laboratory (RFL)',
            'Regional Animal Disease Diagnostic Laboratory (RADDL)',
            'Regional Crop Protection Center (RCPC)',
            'Other',
        ];
    }

    public static function choices()
    {
        $saved = json_decode(
            AppSetting::read(static::KEY) ?: 'null',
            true
        );

        return collect(
            is_array($saved)
                ? $saved
                : static::defaults()
        )
            ->map(function ($name) {
                return trim((string) $name);
            })
            ->filter()
            ->unique(function ($name) {
                return mb_strtolower($name);
            })
            ->reject(function ($name) {
                return in_array(
                    mb_strtolower($name),
                    [
                        'none',
                        'n/a',
                        'non-da',
                        'none (non-da customer)',
                        'other',
                    ],
                    true
                );
            })
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->prepend(static::NONE)
            ->push('Other')
            ->values();
    }
}
