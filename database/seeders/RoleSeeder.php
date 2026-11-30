<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed 5 peran baku SOTK Yunas Studio ke tabel TB_M_ROLES.
     */
    public function run(): void
    {
        $roles = [
            [
                'role_name' => 'pemilik',
                'description' => 'Pemilik (Owner): otoritas tertinggi audit keuangan, persetujuan aset, koreksi jurnal, persetujuan BAP bagi hasil 20:80, serta persetujuan pencairan payroll.',
            ],
            [
                'role_name' => 'manajer',
                'description' => 'Manajer: mengelola order & jadwal studio, verifikasi expense, pengajuan aset, penilaian KPI harian/bulanan, serta melihat & mencetak BAP bagi hasil.',
            ],
            [
                'role_name' => 'fotografer',
                'description' => 'Fotografer: melihat jadwal sesi foto, mengunggah drive_link_raw, mengajukan pengadaan/perawatan aset, serta melihat KPI & slip gaji sendiri.',
            ],
            [
                'role_name' => 'editor',
                'description' => 'Editor: melihat antrean edit, mengunggah drive_link_result, mengajukan pengadaan/perawatan aset, serta melihat KPI & slip gaji sendiri.',
            ],
            [
                'role_name' => 'keuangan',
                'description' => 'Keuangan / Admin: input & verifikasi pembayaran, void pembayaran, approve add-on, bayar expense, kelola jurnal & export, rekap presensi, serta hitung & bayar payroll.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['role_name' => $role['role_name']],
                ['description' => $role['description']]
            );
        }
    }
}
