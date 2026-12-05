<?php

namespace Database\Seeders;

use App\Enums\SensorParameter;
use App\Models\Threshold;
use Illuminate\Database\Seeder;

class ThresholdSeeder extends Seeder
{
    public function run(): void
    {
        $thresholds = [
            [
                'parameter' => SensorParameter::Pm25,
                'warn_max' => 55.5,
                'crit_max' => 150.5,
                'hysteresis' => 5,
                'min_duration_sec' => 60,
                'is_enabled' => true,
            ],
            [
                'parameter' => SensorParameter::GasPpm,
                'warn_max' => 300,
                'crit_max' => 1000,
                'hysteresis' => 50,
                'min_duration_sec' => 60,
                'is_enabled' => true,
            ],
            [
                'parameter' => SensorParameter::Temperature,
                'warn_max' => 35,
                'crit_max' => 40,
                'hysteresis' => 1,
                'min_duration_sec' => 60,
                'is_enabled' => true,
            ],
            [
                'parameter' => SensorParameter::Humidity,
                'warn_max' => null,
                'crit_max' => null,
                'hysteresis' => 0,
                'min_duration_sec' => 60,
                'is_enabled' => false,
            ],
        ];

        foreach ($thresholds as $item) {
            // Note: MySQL allows multiple NULLs in unique (device_id, parameter), so match explicitly whereNull('device_id').
            $existing = Threshold::query()
                ->whereNull('device_id')
                ->where('parameter', $item['parameter'])
                ->first();

            $attributes = [
                'device_id' => null,
                'parameter' => $item['parameter'],
                'warn_min' => null,
                'warn_max' => $item['warn_max'],
                'crit_min' => null,
                'crit_max' => $item['crit_max'],
                'hysteresis' => $item['hysteresis'],
                'min_duration_sec' => $item['min_duration_sec'],
                'is_enabled' => $item['is_enabled'],
            ];

            if ($existing) {
                $existing->update($attributes);
            } else {
                Threshold::query()->create($attributes);
            }
        }
    }
}
