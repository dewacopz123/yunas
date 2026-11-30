<?php

namespace Database\Seeders;

use App\Models\Additional;
use App\Models\Asset;
use App\Models\Customer;
use App\Models\KpiEvaluation;
use App\Models\Package;
use App\Models\Sale;
use App\Models\User;
use App\Services\AssetService;
use App\Services\AttendanceKpiService;
use App\Services\ExpenseService;
use App\Services\SalePaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummySalesAndExpenseSeeder extends Seeder
{
    public function run(
        SalePaymentService $saleService,
        ExpenseService $expenseService,
        AssetService $assetService,
        AttendanceKpiService $attendanceKpiService,
    ): void {
        if (
            Sale::query()->where('order_code', 'ORD-D0001')->exists()
            && \App\Models\Expense::query()->where('expense_code', 'EXP-D0001')->exists()
        ) {
            return;
        }

        // Pastikan master data dasar sudah tersedia
        if (User::query()->count() === 0 || Package::query()->count() === 0) {
            $this->call([
                RoleSeeder::class,
                CoaAccountSeeder::class,
                AppSettingSeeder::class,
                MasterDataSeeder::class,
            ]);
        }

        DB::transaction(function () use ($saleService, $expenseService, $assetService, $attendanceKpiService): void {
            $owner = User::query()->where('username', 'owner')->firstOrFail();
            $manajer = User::query()->where('username', 'manajer')->firstOrFail();
            $fotografer = User::query()->where('username', 'fotografer')->firstOrFail();
            $editor = User::query()->where('username', 'editor')->firstOrFail();
            $keuangan = User::query()->where('username', 'keuangan')->firstOrFail();

            $packages = Package::query()->orderBy('current_price')->get()->values();
            $additionals = Additional::query()->orderBy('id')->get()->values();

            // 1. Buat 15 pelanggan dummy tambahan
            $customerNames = [
                'Andi Pratama', 'Budi Santoso', 'Citra Lestari', 'Dewi Anggraini', 'Eko Saputra',
                'Fajar Nugroho', 'Gita Permata', 'Hendra Wijaya', 'Indah Kusuma', 'Joko Susilo',
                'Kartika Sari', 'Lukman Hakim', 'Maya Puspita', 'Nanda Putri', 'Oki Setiawan',
            ];

            $customers = collect();
            foreach ($customerNames as $idx => $name) {
                $phone = '081399900'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                $customers->push(Customer::updateOrCreate(
                    ['phone' => $phone],
                    [
                        'name' => $name,
                        'email' => 'customer'.($idx + 1).'@dummy.test',
                        'portal_password' => Hash::make('pelanggan123'),
                        'source' => $idx % 3 === 0 ? 'web_booking' : 'walk_in',
                    ]
                ));
            }

            // 2. Buat 100 data dummy Sales (40 di 2026-10, 60 di 2026-11)
            $paymentMethods = ['kas', 'transfer', 'qris'];
            $paymentCounter = 1;

            for ($i = 1; $i <= 100; $i++) {
                $orderCode = 'ORD-D'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                if (Sale::query()->where('order_code', $orderCode)->exists()) {
                    continue;
                }

                $isOct = $i <= 40;
                $month = $isOct ? '2026-10' : '2026-11';
                $day = str_pad((string) ((($i - 1) % 28) + 1), 2, '0', STR_PAD_LEFT);
                $date = "{$month}-{$day}";

                $customer = $customers[($i - 1) % $customers->count()];
                $package = $packages[($i - 1) % $packages->count()];
                $method = $paymentMethods[($i - 1) % count($paymentMethods)];
                $discount = ($i % 10 === 0) ? 50000 : 0;

                $sale = $saleService->createOrder([
                    'customer_id' => $customer->id,
                    'package_id' => $package->id,
                    'order_code' => $orderCode,
                    'invoice_number' => 'INV-D'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'order_source' => $i % 4 === 0 ? 'web_booking' : 'walk_in',
                    'session_date' => $date,
                    'session_time' => sprintf('%02d:00:00', 9 + ($i % 9)),
                    'discount_amount' => $discount,
                    'note' => "Transaksi dummy #{$i} ({$month})",
                ], $manajer->id);

                $total = (float) $sale->total_amount;

                // Variasi skenario pembayaran
                if ($i % 20 === 0) {
                    // 5% hanya DP (belum dilunasi -> masuk 2-101)
                    $dpAmount = min(100000.0, $total);
                    $saleService->recordPayment($sale, [
                        'payment_code' => 'PAY-D'.str_pad((string) $paymentCounter++, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'dp',
                        'payment_method' => $method,
                        'amount' => $dpAmount,
                        'paid_at' => "{$date} 10:00:00",
                    ], $keuangan->id);
                } elseif ($i % 2 === 0) {
                    // DP lalu Pelunasan pada bulan yang sama
                    $dpAmount = 100000.0;
                    $saleService->recordPayment($sale, [
                        'payment_code' => 'PAY-D'.str_pad((string) $paymentCounter++, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'dp',
                        'payment_method' => $method,
                        'amount' => $dpAmount,
                        'paid_at' => "{$date} 09:30:00",
                    ], $keuangan->id);

                    $saleService->recordPayment($sale, [
                        'payment_code' => 'PAY-D'.str_pad((string) $paymentCounter++, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'pelunasan',
                        'payment_method' => $method,
                        'amount' => max(1.0, $total - $dpAmount),
                        'paid_at' => "{$date} 14:30:00",
                    ], $keuangan->id);
                } else {
                    // Lunas langsung di awal
                    $saleService->recordPayment($sale, [
                        'payment_code' => 'PAY-D'.str_pad((string) $paymentCounter++, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'lunas',
                        'payment_method' => $method,
                        'amount' => $total,
                        'paid_at' => "{$date} 11:00:00",
                    ], $keuangan->id);
                }

                // Setiap kelipatan 5 ditambah add-on (pendapatan jasa tambahan 4-102)
                if ($i % 5 === 0 && $additionals->isNotEmpty() && $i % 20 !== 0) {
                    $additional = $additionals[($i / 5) % $additionals->count()];
                    $addon = $saleService->requestAddon($sale->fresh(), $additional, 1, 'kasir', $keuangan->id);
                    $saleService->reviewAddon($addon, 'approved', $keuangan->id, 'Add-on kasir dummy');

                    $saleService->recordPayment($sale->fresh(), [
                        'payment_code' => 'PAY-D'.str_pad((string) $paymentCounter++, 4, '0', STR_PAD_LEFT),
                        'payment_type' => 'tambahan',
                        'payment_method' => $method,
                        'amount' => (float) $addon->subtotal,
                        'paid_at' => "{$date} 16:00:00",
                    ], $keuangan->id);
                }
            }

            // 3. Buat 100 data dummy Expense (40 di 2026-10, 60 di 2026-11)
            $expenseTemplates = [
                ['category' => 'Operasional Studio', 'coa' => '5-101', 'item' => 'Kertas Foto & Tinta Printer', 'qty' => 2, 'price' => 75000],
                ['category' => 'Listrik & Internet', 'coa' => '5-101', 'item' => 'Token Listrik / Kuota Studio', 'qty' => 1, 'price' => 185000],
                ['category' => 'Konsumsi & Kebersihan', 'coa' => '5-101', 'item' => 'Air Mineral & Perlengkapan Kebersihan', 'qty' => 3, 'price' => 45000],
                ['category' => 'Cetak & Frame', 'coa' => '5-101', 'item' => 'Bingkai Foto 10R & Packaging', 'qty' => 4, 'price' => 40000],
                ['category' => 'Software & Langganan', 'coa' => '5-101', 'item' => 'Langganan Editing & Cloud Backup', 'qty' => 1, 'price' => 165000],
                ['category' => 'Tenaga Lepas (Freelance)', 'coa' => '5-102', 'item' => 'Upah Harian Fotografer Freelance', 'qty' => 1, 'price' => 250000],
            ];

            for ($j = 1; $j <= 100; $j++) {
                $expenseCode = 'EXP-D'.str_pad((string) $j, 4, '0', STR_PAD_LEFT);
                if (\App\Models\Expense::query()->where('expense_code', $expenseCode)->exists()) {
                    continue;
                }

                $isOct = $j <= 40;
                $month = $isOct ? '2026-10' : '2026-11';
                $day = str_pad((string) ((($j - 1) % 28) + 1), 2, '0', STR_PAD_LEFT);
                $dateTime = "{$month}-{$day} 15:00:00";

                $tpl = $expenseTemplates[($j - 1) % count($expenseTemplates)];
                $method = ($j % 2 === 0) ? 'transfer' : 'kas';

                $expense = $expenseService->createExpense([
                    'expense_code' => $expenseCode,
                    'expense_date' => $dateTime,
                    'category' => $tpl['category'],
                    'description' => "{$tpl['item']} #{$j}",
                    'input_source' => $j > 40 && $j % 8 === 0 ? 'copy_prev' : 'new',
                    'receipt_file' => "nota-dummy-{$j}.jpg",
                ], [
                    [
                        'coa_code' => $tpl['coa'],
                        'item_name' => $tpl['item'],
                        'qty' => $tpl['qty'],
                        'unit_price' => $tpl['price'],
                    ],
                ], $manajer->id);

                // 90% diverifikasi & dibayar (masuk jurnal beban kas), 10% dibiarkan draft untuk uji verifikasi/pembayaran di UI
                if ($j % 10 !== 0) {
                    $expenseService->verifyExpense($expense, $manajer->id);
                    $expenseService->markPaidAndPostJournal($expense, $method, $keuangan->id);
                }
            }

            // 4. Data pendukung Aset + Depresiasi Non-Kas 5-105 untuk memverifikasi Laba Kas tidak terpotong depresiasi
            if (! Asset::query()->where('asset_code', 'AST-D01')->exists()) {
                $asset = $assetService->requestAsset([
                    'asset_code' => 'AST-D01',
                    'asset_name' => 'Kamera Studio Dummy',
                    'acquisition_cost' => 12000000,
                    'useful_life_months' => 60,
                ], $manajer->id);
                $assetService->approveAsset($asset, $owner->id, '2026-10-01');
                $assetService->recordMonthlyDepreciation($asset, '2026-10', $keuangan->id, '2026-10-28');
                $assetService->recordMonthlyDepreciation($asset, '2026-11', $keuangan->id, '2026-11-28');
            }

            // 5. Presensi & KPI contoh agar perhitungan Payroll (Bonus A + Bonus B) bisa langsung dicoba
            foreach (['2026-10', '2026-11'] as $period) {
                $attendanceKpiService->syncAttendanceBatch([
                    ['user_id' => $fotografer->id, 'attendance_date' => "{$period}-02", 'check_in' => '08:55:00', 'check_out' => '17:00:00', 'status' => 'hadir'],
                    ['user_id' => $editor->id, 'attendance_date' => "{$period}-02", 'check_in' => '09:00:00', 'check_out' => '17:05:00', 'status' => 'hadir'],
                ], 'adms');

                $kpiScores = [
                    [$owner->id, 95, 12],
                    [$manajer->id, 88, 10],
                    [$fotografer->id, 94, 14], // total 108 (>= 105 -> Bonus B 200rb)
                    [$editor->id, 84, 8],      // total 92 (90..104 -> Bonus B 150rb)
                    [$keuangan->id, 78, 5],    // total 83 (75..89 -> Bonus B 100rb)
                ];

                foreach ($kpiScores as [$uid, $base, $appr]) {
                    if (! KpiEvaluation::query()->where('user_id', $uid)->where('period_month', $period)->exists()) {
                        $staff = User::findOrFail($uid);
                        $attendanceKpiService->evaluateMonthlyKpi($staff, $period, $manajer->id, [
                            'base_score' => $base,
                            'appreciation_pts' => $appr,
                        ]);
                    }
                }
            }
        });
    }
}
