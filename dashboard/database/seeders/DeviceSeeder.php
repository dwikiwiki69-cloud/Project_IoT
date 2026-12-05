<?php

namespace Database\Seeders;

use App\Enums\DeviceStatus;
use App\Models\Device;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $devices = [];

        for ($i = 1; $i <= 10; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $devices[] = [
                'device_id' => "sim-{$num}",
                'name' => "Simulator {$num}",
            ];
        }

        $devices[] = ['device_id' => 'node-01', 'name' => 'Titik 1'];
        $devices[] = ['device_id' => 'test-01', 'name' => 'Perangkat Uji'];

        foreach ($devices as $device) {
            Device::query()->updateOrCreate(
                ['device_id' => $device['device_id']],
                [
                    'name' => $device['name'],
                    'status' => DeviceStatus::Unknown,
                    'is_active' => true,
                ],
            );
        }
    }
}
