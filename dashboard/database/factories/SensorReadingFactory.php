<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\SensorReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SensorReading>
 */
class SensorReadingFactory extends Factory
{
    public function definition(): array
    {
        $now = now('UTC');

        return [
            'device_id' => Device::factory(),
            'temperature' => fake()->randomFloat(1, 20, 38),
            'humidity' => fake()->randomFloat(1, 40, 95),
            'pm1_0' => fake()->randomFloat(1, 0, 100),
            'pm2_5' => fake()->randomFloat(1, 0, 200),
            'pm10' => fake()->randomFloat(1, 0, 250),
            'gas_ppm' => fake()->numberBetween(50, 500),
            'gas_raw' => fake()->numberBetween(200, 2000),
            'gas_warming_up' => false,
            'rssi' => fake()->numberBetween(-90, -40),
            'uptime' => fake()->numberBetween(60, 86400),
            'seq' => fake()->numberBetween(1, 10000),
            'recorded_at' => $now,
            'received_at' => $now,
        ];
    }
}
