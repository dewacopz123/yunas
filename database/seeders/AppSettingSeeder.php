<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'bonus_a_min_omzet' => '15000000',
            'bonus_a_target_omzet' => '20000000',
            'bonus_a_stretch_omzet' => '25000000',
            'adms_sync_token' => 'yunas-adms-local-bridge',
        ];

        foreach ($settings as $key => $value) {
            AppSetting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value]
            );
        }
    }
}
