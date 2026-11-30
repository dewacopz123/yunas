<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Journal;
use App\Models\Sale;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\ProfitSharingService;
use Database\Seeders\DummySalesAndExpenseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DummySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_dummy_seeder_generates_100_sales_and_100_expenses_ready_for_payroll_and_profit_sharing(): void
    {
        $this->seed(DummySalesAndExpenseSeeder::class);
        // Jalankan ulang untuk memastikan idempoten
        $this->seed(DummySalesAndExpenseSeeder::class);

        $this->assertSame(100, Sale::query()->where('order_code', 'like', 'ORD-D%')->count());
        $this->assertSame(100, Expense::query()->where('expense_code', 'like', 'EXP-D%')->count());

        // Pastikan seluruh jurnal terbentuk dalam kondisi seimbang
        $this->assertSame(0, Journal::query()->where('is_balanced', false)->count());

        // Pastikan Laba Kas 2026-10 & 2026-11 positif dan siap untuk Bagi Hasil + Payroll Bonus A/B
        $profitService = app(ProfitSharingService::class);
        $oct = $profitService->calculateAndSaveDraft('2026-10');
        $nov = $profitService->calculateAndSaveDraft('2026-11');

        $this->assertGreaterThan(20000000, (float) $oct->total_revenue);
        $this->assertGreaterThan(0, (float) $oct->cash_profit);
        $this->assertGreaterThan(25000000, (float) $nov->total_revenue);
        $this->assertGreaterThan(0, (float) $nov->cash_profit);

        $payrollService = app(PayrollService::class);
        $fotografer = User::query()->where('username', 'fotografer')->firstOrFail();
        $payrollNov = $payrollService->calculateMonthlyPayroll($fotografer, '2026-11');

        $this->assertSame('300000.00', $payrollNov->bonus_a_omzet);
        $this->assertSame('200000.00', $payrollNov->bonus_b_kpi);
    }
}
