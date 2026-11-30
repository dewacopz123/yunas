<?php

namespace Database\Seeders;

use App\Models\Additional;
use App\Models\Customer;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::query()->pluck('id', 'role_name');

        $users = [
            [
                'username' => 'owner',
                'name' => 'Pemilik Yunas Studio',
                'email' => 'owner@yunasstudio.test',
                'role_name' => 'pemilik',
                'employment_type' => 'tetap',
                'base_salary' => 5000000,
                'fingerprint_uid' => 'FP-001',
            ],
            [
                'username' => 'manajer',
                'name' => 'Manajer Studio',
                'email' => 'manajer@yunasstudio.test',
                'role_name' => 'manajer',
                'employment_type' => 'tetap',
                'base_salary' => 3500000,
                'fingerprint_uid' => 'FP-002',
            ],
            [
                'username' => 'fotografer',
                'name' => 'Fotografer Studio',
                'email' => 'fotografer@yunasstudio.test',
                'role_name' => 'fotografer',
                'employment_type' => 'tetap',
                'base_salary' => 2500000,
                'fingerprint_uid' => 'FP-003',
            ],
            [
                'username' => 'editor',
                'name' => 'Editor Studio',
                'email' => 'editor@yunasstudio.test',
                'role_name' => 'editor',
                'employment_type' => 'tetap',
                'base_salary' => 2500000,
                'fingerprint_uid' => 'FP-004',
            ],
            [
                'username' => 'keuangan',
                'name' => 'Admin Keuangan',
                'email' => 'keuangan@yunasstudio.test',
                'role_name' => 'keuangan',
                'employment_type' => 'tetap',
                'base_salary' => 2800000,
                'fingerprint_uid' => 'FP-005',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                [
                    'role_id' => $roles[$user['role_name']],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'password' => Hash::make('password'),
                    'employment_type' => $user['employment_type'],
                    'base_salary' => $user['base_salary'],
                    'fingerprint_uid' => $user['fingerprint_uid'],
                    'is_active' => true,
                ]
            );
        }

        $packages = [
            ['product_category' => 'Birthday', 'package_tier' => 'Bronze', 'current_price' => 300000, 'max_photos_for_edit' => 10, 'duration_minutes' => 45],
            ['product_category' => 'Birthday', 'package_tier' => 'Silver', 'current_price' => 650000, 'max_photos_for_edit' => 20, 'duration_minutes' => 60],
            ['product_category' => 'Birthday', 'package_tier' => 'Gold', 'current_price' => 800000, 'max_photos_for_edit' => 30, 'duration_minutes' => 90],
        ];

        foreach ($packages as $pkgData) {
            $pkg = Package::updateOrCreate(
                ['product_category' => $pkgData['product_category'], 'package_tier' => $pkgData['package_tier']],
                $pkgData + ['is_active' => true]
            );

            if ($pkg->items()->count() === 0) {
                PackageItem::create([
                    'package_id' => $pkg->id,
                    'item_category' => 'soft_file',
                    'item_name' => 'Soft File Edited',
                    'default_qty' => $pkg->max_photos_for_edit,
                ]);
                PackageItem::create([
                    'package_id' => $pkg->id,
                    'item_category' => 'cetak',
                    'item_name' => 'Cetak 4R',
                    'default_qty' => 5,
                    'print_size_label' => '4R',
                ]);
            }
        }

        Additional::updateOrCreate(['name' => 'Extra Edit Photo'], ['category' => 'Foto', 'current_price' => 25000, 'is_active' => true]);
        Additional::updateOrCreate(['name' => 'Balon Tiup'], ['category' => 'Properti', 'current_price' => 50000, 'is_active' => true]);

        Customer::updateOrCreate(
            ['phone' => '081200000001'],
            [
                'name' => 'Relingga',
                'email' => 'relingga@example.test',
                'portal_password' => Hash::make('pelanggan123'),
                'source' => 'walk_in',
            ]
        );
    }
}
