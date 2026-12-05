<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'telegram_bot_token' => null,
            'telegram_chat_id' => null,
            'raw_retention_days' => '30',
            'display_timezone' => 'Asia/Jakarta',
            'offline_timeout_sec' => '60',
            'notification_cooldown_min' => '10',
            'humidity_pm_inaccurate' => '85',
        ];

        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }
    }
}
