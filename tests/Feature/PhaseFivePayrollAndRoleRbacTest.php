<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\KpiEvaluation;
use App\Models\Role;
use App\Models\User;
use App\Services\JournalService;
use App\Services\PayrollService;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class PhaseFivePayrollAndRoleRbacTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $manajer;
    private User $fotografer;
    private User $editor;
    private User $keuangan;
    private User $freelancer;
    private JournalService $journalService;
    private PayrollService $payrollService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class, AppSettingSeeder::class]);

        $roles = Role::query()->pluck('id', 'role_name');

        $this->owner = User::create(['role_id' => $roles['pemilik'], 'name' => 'Owner', 'username' => 'own5', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 5000000, 'is_active' => true]);
        $this->manajer = User::create(['role_id' => $roles['manajer'], 'name' => 'Manajer', 'username' => 'mgr5', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 3500000, 'is_active' => true]);
        $this->fotografer = User::create(['role_id' => $roles['fotografer'], 'name' => 'Fotografer', 'username' => 'ftg5', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2500000, 'is_active' => true]);
        $this->editor = User::create(['role_id' => $roles['editor'], 'name' => 'Editor', 'username' => 'edt5', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2500000, 'is_active' => true]);
        $this->keuangan = User::create(['role_id' => $roles['keuangan'], 'name' => 'Keuangan', 'username' => 'keu5', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2800000, 'is_active' => true]);
        $this->freelancer = User::create(['role_id' => $roles['fotografer'], 'name' => 'Freelance', 'username' => 'frl5', 'password' => Hash::make('pw'), 'employment_type' => 'freelance', 'base_salary' => 0, 'is_active' => true]);

        $this->journalService = app(JournalService::class);
        $this->payrollService = app(PayrollService::class);
    }

    public function test_sk_bonus_1_nov_2026_payroll_tiers_and_auto_journal(): void
    {
        // November 2026: Omzet Rp 26.000.000 (Stretch >= 25jt) & Beban Kas Rp 10.000.000 -> Laba Kas +16jt
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-15',
            'reference_type' => 'sale',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-102', 'debit' => 26000000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 26000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-20',
            'reference_type' => 'exp',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 10000000, 'credit' => 0],
            ['account_code' => '1-102', 'debit' => 0, 'credit' => 10000000],
        ]);

        // Fotografer KPI total 108 (>= 105 -> Bonus B Rp 200.000) + Bonus A Rp 300.000
        KpiEvaluation::create([
            'user_id' => $this->fotografer->id,
            'evaluator_id' => $this->manajer->id,
            'period_month' => '2026-11',
            'base_score' => 95,
            'appreciation_pts' => 13,
            'total_score' => 108,
            'objection_status' => 'none',
            'major_violation' => false,
            'status' => 'approved',
        ]);

        // Editor KPI rendah (60 < 75 -> Bonus B Rp 0), gaji pokok tetap utuh Rp 2.500.000!
        KpiEvaluation::create([
            'user_id' => $this->editor->id,
            'evaluator_id' => $this->manajer->id,
            'period_month' => '2026-11',
            'base_score' => 60,
            'appreciation_pts' => 0,
            'total_score' => 60,
            'objection_status' => 'none',
            'major_violation' => false,
            'status' => 'approved',
        ]);

        // Manajer pelanggaran berat (major_violation = true -> Bonus B Rp 0)
        KpiEvaluation::create([
            'user_id' => $this->manajer->id,
            'evaluator_id' => $this->owner->id,
            'period_month' => '2026-11',
            'base_score' => 100,
            'appreciation_pts' => 15,
            'total_score' => 115,
            'objection_status' => 'none',
            'major_violation' => true,
            'status' => 'approved',
        ]);

        $payFoto = $this->payrollService->calculateMonthlyPayroll($this->fotografer, '2026-11');
        $this->assertSame('2500000.00', $payFoto->base_salary);
        $this->assertSame('300000.00', $payFoto->bonus_a_omzet);
        $this->assertSame('200000.00', $payFoto->bonus_b_kpi);
        $this->assertSame('3000000.00', $payFoto->total_payout);

        $payEditor = $this->payrollService->calculateMonthlyPayroll($this->editor, '2026-11');
        $this->assertSame('2500000.00', $payEditor->base_salary);
        $this->assertSame('300000.00', $payEditor->bonus_a_omzet);
        $this->assertSame('0.00', $payEditor->bonus_b_kpi);

        $payMgr = $this->payrollService->calculateMonthlyPayroll($this->manajer, '2026-11');
        $this->assertSame('0.00', $payMgr->bonus_b_kpi);

        // Validasi tanggal maksimal pencairan tgl 10 bulan berikutnya
        $this->assertThrows(
            fn () => $this->payrollService->approveAndPayPayroll($payFoto, $this->owner->id, 'transfer', '2026-12-11'),
            InvalidArgumentException::class
        );

        $paidFoto = $this->payrollService->approveAndPayPayroll($payFoto, $this->owner->id, 'transfer', '2026-12-09');
        $this->assertSame('paid', $paidFoto->payment_status);
        $lines = $paidFoto->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('2500000.00', $lines['5-103']->debit);
        $this->assertSame('500000.00', $lines['5-104']->debit);
        $this->assertSame('3000000.00', $lines['1-102']->credit);

        // Desember 2026: Laba Kas < 0 (Omzet 15jt, Beban 16jt -> Laba Kas -1jt) => Bonus A = 0, Bonus B tetap cair jika KPI >= 75
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-12-10',
            'reference_type' => 'sale',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 15000000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 15000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-12-15',
            'reference_type' => 'exp',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 16000000, 'credit' => 0],
            ['account_code' => '1-101', 'debit' => 0, 'credit' => 16000000],
        ]);
        KpiEvaluation::create([
            'user_id' => $this->fotografer->id,
            'evaluator_id' => $this->manajer->id,
            'period_month' => '2026-12',
            'base_score' => 80,
            'appreciation_pts' => 10,
            'total_score' => 90,
            'objection_status' => 'none',
            'major_violation' => false,
            'status' => 'approved',
        ]);

        $decPay = $this->payrollService->calculateMonthlyPayroll($this->fotografer, '2026-12');
        $this->assertSame('0.00', $decPay->bonus_a_omzet);
        $this->assertSame('150000.00', $decPay->bonus_b_kpi);

        // Freelance ditolak dari payroll bulanan
        $this->assertThrows(
            fn () => $this->payrollService->calculateMonthlyPayroll($this->freelancer, '2026-11'),
            InvalidArgumentException::class
        );
    }

    public function test_five_sotk_role_authorization_matrix(): void
    {
        $asset = Asset::create([
            'asset_code' => 'AST-99',
            'asset_name' => 'Lampu Studio',
            'requested_by' => $this->fotografer->id,
            'acquisition_cost' => 3000000,
            'useful_life_months' => 60,
            'status' => 'pending',
        ]);

        // Fotografer & Editor tidak boleh buka Expense, Jurnal, Bagi Hasil, atau menghitung Payroll
        $this->actingAs($this->fotografer, 'web')->get('/expenses')->assertForbidden();
        $this->actingAs($this->editor, 'web')->get('/journals')->assertForbidden();
        $this->actingAs($this->fotografer, 'web')->get('/profit-sharing')->assertForbidden();
        $this->actingAs($this->fotografer, 'web')->post('/payrolls/calculate', ['user_id' => $this->fotografer->id, 'period_month' => '2026-11'])->assertForbidden();

        // Manajer boleh lihat bagi hasil & isi KPI, tapi dilarang approve aset / finalisasi BAP / hitung payroll
        $this->actingAs($this->manajer, 'web')->get('/profit-sharing')->assertOk();
        $this->actingAs($this->manajer, 'web')->post("/assets/{$asset->id}/approve")->assertForbidden();
        $this->actingAs($this->manajer, 'web')->post('/payrolls/calculate', ['user_id' => $this->fotografer->id, 'period_month' => '2026-11'])->assertForbidden();

        // Keuangan dilarang approve aset atau reverse jurnal, tapi boleh hitung payroll
        $this->actingAs($this->keuangan, 'web')->post("/assets/{$asset->id}/approve")->assertForbidden();
        $this->actingAs($this->keuangan, 'web')->post('/payrolls/calculate', ['user_id' => $this->fotografer->id, 'period_month' => '2026-11'])->assertRedirect();

        // Pemilik berhak approve aset
        $this->actingAs($this->owner, 'web')->post("/assets/{$asset->id}/approve")->assertRedirect();
        $this->assertSame('aktif', $asset->fresh()->status);

        // Slip payroll: fotografer hanya melihat slip dirinya sendiri
        $this->payrollService->calculateMonthlyPayroll($this->editor, '2026-11');
        $this->actingAs($this->fotografer, 'web')
            ->get('/payrolls')
            ->assertOk()
            ->assertSee('Fotografer')
            ->assertDontSee('Editor');

        // Smoke test seluruh halaman utama internal untuk Pemilik, Keuangan, dan Login
        $this->actingAs($this->owner, 'web')->get('/dashboard')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/customers')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/sales')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/expenses')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/assets')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/journals')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/profit-sharing')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/attendances')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/kpi')->assertOk();
        $this->actingAs($this->owner, 'web')->get('/payrolls')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/portal/login')->assertOk();
    }
}
