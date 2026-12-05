<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Models\Device;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'device_id' => 'node-' . fake()->unique()->numberBetween(1, 999),
            'name' => 'Titik ' . fake()->streetName(),
            'location_note' => fake()->address(),
            'latitude' => fake()->latitude(-6.3, -6.1),
            'longitude' => fake()->longitude(106.7, 106.9),
            'fw_version' => '1.0.0',
            'ip_address' => fake()->localIpv4(),
            'status' => DeviceStatus::Unknown,
            'last_seen_at' => null,
            'last_reading_id' => null,
            'is_active' => true,
        ];
    }
}
