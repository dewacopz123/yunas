<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\User;
use App\Services\ExpenseService;
use Illuminate\Database\Seeder;

class MultiItemExpenseSampleSeeder extends Seeder
{
    public function run(ExpenseService $expenseService): void
    {
        $manajer = User::query()->where('username', 'manajer')->firstOrFail();
        $keuangan = User::query()->where('username', 'keuangan')->firstOrFail();

        if (! Expense::query()->where('expense_code', 'EXP-M0001')->exists()) {
            $e1 = $expenseService->createExpense([
                'expense_code' => 'EXP-M0001',
                'expense_date' => '2026-11-28 11:00:00',
                'category' => 'Belanja Perlengkapan Studio',
                'description' => 'Pembelian aksesoris & kabel studio (3 barang)',
                'input_source' => 'new',
                'receipt_file' => 'nota-multi-001.jpg',
            ], [
                ['coa_code' => '5-101', 'item_name' => 'Kabel HDMI 5 Meter', 'qty' => 2, 'unit_price' => 75000],
                ['coa_code' => '5-101', 'item_name' => 'Baterai AA Rechargeable (Pack)', 'qty' => 4, 'unit_price' => 45000],
                ['coa_code' => '5-101', 'item_name' => 'Lakban Gaffer Hitam', 'qty' => 2, 'unit_price' => 60000],
            ], $manajer->id);
            $expenseService->verifyExpense($e1, $manajer->id);
            $expenseService->markPaidAndPostJournal($e1, 'transfer', $keuangan->id);
        }

        if (! Expense::query()->where('expense_code', 'EXP-M0002')->exists()) {
            $e2 = $expenseService->createExpense([
                'expense_code' => 'EXP-M0002',
                'expense_date' => '2026-11-29 14:30:00',
                'category' => 'Cetak & Dukungan Event',
                'description' => 'Belanja cetak + upah asisten freelance (3 barang)',
                'input_source' => 'new',
                'receipt_file' => 'nota-multi-002.jpg',
            ], [
                ['coa_code' => '5-101', 'item_name' => 'Kertas Foto Silky A4 (Pack)', 'qty' => 3, 'unit_price' => 85000],
                ['coa_code' => '5-101', 'item_name' => 'Tinta Printer Epson 6 Warna', 'qty' => 1, 'unit_price' => 320000],
                ['coa_code' => '5-102', 'item_name' => 'Upah Asisten Fotografer Event', 'qty' => 1, 'unit_price' => 250000],
            ], $manajer->id);
            $expenseService->verifyExpense($e2, $manajer->id);
            $expenseService->markPaidAndPostJournal($e2, 'transfer', $keuangan->id);
        }

        if (! Expense::query()->where('expense_code', 'EXP-M0003')->exists()) {
            $e3 = $expenseService->createExpense([
                'expense_code' => 'EXP-M0003',
                'expense_date' => '2026-11-30 16:00:00',
                'category' => 'Operasional Akhir Bulan',
                'description' => 'Draft nota multi-barang untuk uji verifikasi & bayar',
                'input_source' => 'new',
                'receipt_file' => 'nota-multi-003.jpg',
            ], [
                ['coa_code' => '5-101', 'item_name' => 'Diffuser Lampu LED Studio', 'qty' => 2, 'unit_price' => 110000],
                ['coa_code' => '5-101', 'item_name' => 'Kain Backdrop Putih 3x6m', 'qty' => 1, 'unit_price' => 275000],
                ['coa_code' => '5-101', 'item_name' => 'Konsumsi Tim Sesi Wisuda', 'qty' => 5, 'unit_price' => 30000],
            ], $manajer->id);
            // Tandai 1 item sudah terverifikasi agar terlihat progres cek 1/3
            $expenseService->toggleItemVerification($e3->items->first(), true, $manajer->id);
        }
    }
}
