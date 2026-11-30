<?php

namespace Database\Seeders;

use App\Models\CoaAccount;
use Illuminate\Database\Seeder;

class CoaAccountSeeder extends Seeder
{
    /**
     * Seed standar 17 akun COA ke tabel TB_M_COA_ACCOUNTS sesuai blueprint akuntansi.
     */
    public function run(): void
    {
        $accounts = [
            [
                'account_code' => '1-101',
                'account_name' => 'Kas Studio',
                'account_type' => 'aset',
                'normal_balance' => 'D',
                'usage_note' => 'Transaksi tunai masuk/keluar di studio',
            ],
            [
                'account_code' => '1-102',
                'account_name' => 'Bank Studio (Transfer / QRIS)',
                'account_type' => 'aset',
                'normal_balance' => 'D',
                'usage_note' => 'Pembayaran DP/lunas non-tunai & transfer operasional',
            ],
            [
                'account_code' => '1-201',
                'account_name' => 'Aset Tetap Peralatan Studio',
                'account_type' => 'aset',
                'normal_balance' => 'D',
                'usage_note' => 'Kamera, lensa, lampu flash, PC, AC, mesin fingerprint',
            ],
            [
                'account_code' => '1-202',
                'account_name' => 'Akumulasi Depresiasi Aset',
                'account_type' => 'aset',
                'normal_balance' => 'K',
                'usage_note' => 'Akumulasi penyusutan peralatan (masa pakai 5 tahun / 60 bulan)',
            ],
            [
                'account_code' => '2-101',
                'account_name' => 'Uang Muka Pelanggan (DP)',
                'account_type' => 'kwj',
                'normal_balance' => 'K',
                'usage_note' => 'Menampung pembayaran DP sebelum jasa selesai/lunas',
            ],
            [
                'account_code' => '2-102',
                'account_name' => 'Utang Bonus & Bagi Hasil',
                'account_type' => 'kwj',
                'normal_balance' => 'K',
                'usage_note' => 'Bonus/bagi hasil yang sudah dihitung sebelum dicairkan',
            ],
            [
                'account_code' => '3-101',
                'account_name' => 'Modal Pemilik',
                'account_type' => 'eku',
                'normal_balance' => 'K',
                'usage_note' => 'Setoran modal awal & pendanaan aset oleh Pemilik',
            ],
            [
                'account_code' => '3-201',
                'account_name' => 'Bagi Hasil Pemilik (80%)',
                'account_type' => 'eku',
                'normal_balance' => 'D',
                'usage_note' => 'Pencairan porsi 80% laba kas sesuai BAP',
            ],
            [
                'account_code' => '3-202',
                'account_name' => 'Bagi Hasil Manajer (20%)',
                'account_type' => 'eku',
                'normal_balance' => 'D',
                'usage_note' => 'Pencairan porsi 20% laba kas sesuai BAP',
            ],
            [
                'account_code' => '4-101',
                'account_name' => 'Pendapatan Jasa Foto',
                'account_type' => 'pnd',
                'normal_balance' => 'K',
                'usage_note' => 'Paket foto (Prewedding, Birthday, Wisuda, Keluarga, Event)',
            ],
            [
                'account_code' => '4-102',
                'account_name' => 'Pendapatan Jasa Tambahan',
                'account_type' => 'pnd',
                'normal_balance' => 'K',
                'usage_note' => 'Additional photo, cetak tambahan, properti ekstra (Balon Tiup, dll.)',
            ],
            [
                'account_code' => '4-103',
                'account_name' => 'Pendapatan Pembatalan (DP Hangus)',
                'account_type' => 'pnd',
                'normal_balance' => 'K',
                'usage_note' => 'Pengakuan DP hangus jika pelanggan membatalkan pesanan',
            ],
            [
                'account_code' => '5-101',
                'account_name' => 'Beban Operasional Studio',
                'account_type' => 'bbn',
                'normal_balance' => 'D',
                'usage_note' => 'Listrik/PLN, internet, cetak, kertas foto, konsumsi, admin bank, sewa, Adobe',
            ],
            [
                'account_code' => '5-102',
                'account_name' => 'Beban Tenaga Lepas (Freelance)',
                'account_type' => 'bbn',
                'normal_balance' => 'D',
                'usage_note' => 'Upah harian fotografer freelance saat studio ramai (non-KPI)',
            ],
            [
                'account_code' => '5-103',
                'account_name' => 'Beban Gaji Pokok Pegawai',
                'account_type' => 'bbn',
                'normal_balance' => 'D',
                'usage_note' => 'Gaji pokok bulat staf tetap, Manajer, dan Pemilik',
            ],
            [
                'account_code' => '5-104',
                'account_name' => 'Beban Bonus Pegawai (Bonus A + B)',
                'account_type' => 'bbn',
                'normal_balance' => 'D',
                'usage_note' => 'Bonus omzet tim & kinerja individu (bayar maks tgl 10, ikut bagi hasil)',
            ],
            [
                'account_code' => '5-105',
                'account_name' => 'Beban Depresiasi Aset',
                'account_type' => 'bbn',
                'normal_balance' => 'D',
                'usage_note' => 'Pencatatan penyusutan bulanan (Harga Perolehan / 60 bln; tidak memotong laba kas)',
            ],
        ];

        foreach ($accounts as $account) {
            CoaAccount::updateOrCreate(
                ['account_code' => $account['account_code']],
                [
                    'account_name' => $account['account_name'],
                    'account_type' => $account['account_type'],
                    'normal_balance' => $account['normal_balance'],
                    'usage_note' => $account['usage_note'],
                ]
            );
        }
    }
}
