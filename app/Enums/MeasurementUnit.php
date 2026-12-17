<?php

namespace App\Enums;

enum MeasurementUnit: string
{
    case Kg = 'kg';
    case Lb = 'lb';
    case Reps = 'reps';
    case Seconds = 'seconds';
    case Minutes = 'minutes';
    case Meters = 'meters';
    case Kilometers = 'kilometers';

    /**
     * @return list<self>
     */
    public static function weightUnits(): array
    {
        return [
            self::Kg,
            self::Lb,
        ];
    }

    public function isWeightUnit(): bool
    {
        return in_array($this, self::weightUnits(), true);
    }
}
