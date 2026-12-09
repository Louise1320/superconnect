<?php

namespace App\Support;

class DigosBarangays
{
    /**
     * All barangays of Digos City, Davao del Sur.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $names = [
            'Aplaya',
            'Balabag',
            'Biao',
            'Binaton',
            'Cogon',
            'Colorado',
            'Dawis',
            'Dulangan',
            'Goma',
            'Igpit',
            'Kapatagan',
            'Kiagot',
            'Lungag',
            'Mahayahay',
            'Matti',
            'Ruparan',
            'San Agustin',
            'San Jose',
            'San Miguel',
            'San Roque',
            'Sinawilan',
            'Soong',
            'Tiguman',
            'Tres de Mayo',
            'Zone 1',
            'Zone 2',
            'Zone 3',
        ];

        return array_combine($names, $names);
    }

    /**
     * @return array<int, string>
     */
    public static function list(): array
    {
        return array_values(self::options());
    }
}
