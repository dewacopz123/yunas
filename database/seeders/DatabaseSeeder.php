<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed master data baku (Role, COA, AppSettings, dan data awal operasional).
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CoaAccountSeeder::class,
            AppSettingSeeder::class,
            MasterDataSeeder::class,
        ]);
    }
}
