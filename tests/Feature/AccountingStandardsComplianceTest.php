<?php

namespace Tests\Feature;

use App\Models\CoaAccount;
use App\Models\Customer;
use App\Models\Journal;
use App\Models\Package;
use App\Models\Role;
use App\Models\User;
use App\Services\FinancialReportService;
use App\Services\GeneralLedgerService;
use App\Services\JournalService;
use App\Services\ProfitSharingService;
use App\Services\SalePaymentService;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class AccountingStandardsComplianceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $keuangan;
    private User $fotografer;
    private JournalService $journalService;
    private GeneralLedgerService $ledgerService;
    private FinancialReportService $reportService;
    private ProfitSharingService $profitSharingService;
    private SalePaymentService $salePaymentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class]);

        $roles = Role::query()->pluck('id', 'role_name');

        $this->owner = User::create(['role_id' => $roles['pemilik'], 'name' => 'Owner Std', 'username' => 'own_std', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 5000000, 'is_active' => true]);
        $this->keuangan = User::create(['role_id' => $roles['keuangan'], 'name' => 'Keuangan Std', 'username' => 'keu_std', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2800000, 'is_active' => true]);
        $this->fotografer = User::create(['role_id' => $roles['fotografer'], 'name' => 'Foto Std', 'username' => 'ftg_std', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2500000, 'is_active' => true]);

        $this->journalService = app(JournalService::class);
        $this->ledgerService = app(GeneralLedgerService::class);
        $this->reportService = app(FinancialReportService::class);
        $this->profitSharingService = app(ProfitSharingService::class);
        $this->salePaymentService = app(SalePaymentService::class);
    }

    public function test_journal_line_immutability_single_side_validation_and_reversal_guards(): void
    {
        // 1. Baris dengan debit > 0 DAN credit > 0 sekaligus harus ditolak
        $this->assertThrows(function (): void {
            $this->journalService->createBalancedJournal([
                'journal_date' => '2026-11-05',
                'reference_type' => 'adj',
                'created_by' => $this->keuangan->id,
            ], [
                ['account_code' => '1-101', 'debit' => 100000, 'credit' => 100000],
                ['account_code' => '3-101', 'debit' => 0, 'credit' => 0],
            ]);
        }, InvalidArgumentException::class);

        // 2. JournalLine harus immutable (tidak boleh update/delete)
        $journal = $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-05',
            'reference_type' => 'adj',
            'description' => 'Setoran modal awal',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 5000000, 'credit' => 0],
            ['account_code' => '3-101', 'debit' => 0, 'credit' => 5000000],
        ]);

        $line = $journal->lines->first();
        $this->assertThrows(fn () => $line->update(['debit' => 1]), LogicException::class);
        $this->assertThrows(fn () => $line->delete(), LogicException::class);

        // 3. Reversal atas jurnal pembalik (reversal of a reversal) harus ditolak
        $reversal = $this->journalService->createReversalJournal($journal, $this->owner->id, 'Salah nominal', '2026-11-06');
        $this->assertThrows(
            fn () => $this->journalService->createReversalJournal($reversal, $this->owner->id, 'Balik lagi', '2026-11-07'),
            InvalidArgumentException::class
        );

        // 4. Integritas Sub-Ledger: jurnal pembayaran aktif tidak boleh dibalik langsung tanpa Void Pembayaran
        $customer = Customer::create(['name' => 'Test Sub', 'phone' => '0899999999', 'source' => 'walk_in']);
        $pkg = Package::create(['product_category' => 'Birthday', 'package_tier' => 'Mini', 'current_price' => 300000, 'max_photos_for_edit' => 5, 'duration_minutes' => 30, 'is_active' => true]);
        $sale = $this->salePaymentService->createOrder(['customer_id' => $customer->id, 'package_id' => $pkg->id], $this->keuangan->id);
        $payment = $this->salePaymentService->recordPayment($sale, [
            'payment_type' => 'dp',
            'payment_method' => 'kas',
            'amount' => 100000,
            'paid_at' => '2026-11-08 10:00:00',
        ], $this->keuangan->id);

        $this->assertThrows(
            fn () => $this->journalService->createReversalJournal($payment->journal, $this->owner->id, 'Balik paksa tanpa void', '2026-11-08'),
            InvalidArgumentException::class
        );

        // Lewat voidPayment sub-ledger tetap sinkron dan reversal berhasil
        $this->salePaymentService->voidPayment($payment, $this->keuangan->id, 'Void resmi');
        $this->assertSame('void', $payment->fresh()->status);
        $this->assertDatabaseHas('TB_T_JOURNALS', ['reversed_journal_id' => $payment->journal_id]);
    }

    public function test_period_lock_blocks_posting_to_finalized_month_and_service_supports_compound_entries(): void
    {
        $kasId = CoaAccount::query()->where('account_code', '1-101')->value('id');
        $bankId = CoaAccount::query()->where('account_code', '1-102')->value('id');
        $bbnId = CoaAccount::query()->where('account_code', '5-101')->value('id');

        // Pencatatan majemuk internal oleh service tetap berimbang
        $cmp = $this->journalService->createBalancedJournal([
            'journal_date' => '2026-10-15',
            'reference_type' => 'exp',
            'transaction_code' => 'EXP-CMP-01',
            'description' => 'Pembayaran campuran tunai & bank',
            'created_by' => $this->keuangan->id,
        ], [
            ['coa_id' => $bbnId, 'debit' => 500000, 'credit' => 0],
            ['coa_id' => $kasId, 'debit' => 0, 'credit' => 200000],
            ['coa_id' => $bankId, 'debit' => 0, 'credit' => 300000],
        ]);

        $this->assertCount(3, $cmp->lines);
        $this->assertCount(1, $cmp->debitLines());
        $this->assertCount(2, $cmp->creditLines());

        // Tambahkan pendapatan Oktober lalu finalisasi BAP Oktober 2026 (mengunci periode 2026-10)
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-10-20',
            'reference_type' => 'sale',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-102', 'debit' => 2500000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 2500000],
        ]);

        $draft = $this->profitSharingService->calculateAndSaveDraft('2026-10');
        $this->profitSharingService->finalizeBap($draft, $this->owner->id, '2026-10-31');

        // Posting baru pada periode 2026-10 yang sudah final ditolak oleh engine
        $this->assertThrows(function () use ($bbnId, $kasId): void {
            $this->journalService->createBalancedJournal([
                'journal_date' => '2026-10-25',
                'reference_type' => 'exp',
                'description' => 'Coba backdate ke bulan terkunci',
                'created_by' => $this->keuangan->id,
            ], [
                ['coa_id' => $bbnId, 'debit' => 100000, 'credit' => 0],
                ['coa_id' => $kasId, 'debit' => 0, 'credit' => 100000],
            ]);
        }, InvalidArgumentException::class);
    }

    public function test_nominal_vs_real_fiscal_year_reset_and_balanced_financial_reports(): void
    {
        // Transaksi Tahun Buku 2026
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-01-10', 'reference_type' => 'adj', 'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 10000000, 'credit' => 0],
            ['account_code' => '3-101', 'debit' => 0, 'credit' => 10000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-10', 'reference_type' => 'sale', 'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 5000000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 5000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-12', 'reference_type' => 'exp', 'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 2000000, 'credit' => 0],
            ['account_code' => '1-101', 'debit' => 0, 'credit' => 2000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-15', 'reference_type' => 'asset', 'created_by' => $this->owner->id,
        ], [
            ['account_code' => '1-201', 'debit' => 6000000, 'credit' => 0],
            ['account_code' => '3-101', 'debit' => 0, 'credit' => 6000000],
        ]);
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-28', 'reference_type' => 'depr', 'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-105', 'debit' => 100000, 'credit' => 0],
            ['account_code' => '1-202', 'debit' => 0, 'credit' => 100000],
        ]);

        $draft = $this->profitSharingService->calculateAndSaveDraft('2026-11');
        $this->profitSharingService->finalizeBap($draft, $this->owner->id, '2026-11-30');

        // 1. Cek Laba Rugi & Neraca akhir 2026
        $is2026 = $this->reportService->buildIncomeStatement('2026-01-01', '2026-12-31');
        $this->assertSame(5000000.0, $is2026['total_revenue']);
        $this->assertSame(2000000.0, $is2026['total_cash_expense']);
        $this->assertSame(3000000.0, $is2026['cash_profit']);
        $this->assertSame(2900000.0, $is2026['net_accounting_profit']);

        $bs2026 = $this->reportService->buildBalanceSheet('2026-12-31');
        $this->assertTrue($bs2026['is_balanced']);
        $this->assertSame(15900000.0, $bs2026['total_assets']);
        $this->assertSame(15900000.0, $bs2026['total_liabilities_and_equity']);

        // 2. Masuk Tahun Buku 2027: Akun Nominal (4-101, 5-101) reset opening = 0, Akun Riil (1-101) kumulatif!
        $kas = CoaAccount::query()->where('account_code', '1-101')->firstOrFail();
        $pnd = CoaAccount::query()->where('account_code', '4-101')->firstOrFail();

        $kas2027 = $this->ledgerService->buildAccountLedger($kas, '2027-01-01', '2027-01-31');
        $pnd2027 = $this->ledgerService->buildAccountLedger($pnd, '2027-01-01', '2027-01-31');

        $this->assertSame(13000000.0, $kas2027['opening_balance']);
        $this->assertSame(0.0, $pnd2027['opening_balance']);

        // Neraca & Trial Balance 2027 tetap seimbang penuh lintas tahun buku!
        $summary2027 = $this->ledgerService->buildSummary('2027-01-01', '2027-01-31', null, true);
        $this->assertTrue($summary2027['totals']['is_balanced']);
        $this->assertSame(-100000.0, $summary2027['prior_retained_earnings']);

        $bs2027 = $this->reportService->buildBalanceSheet('2027-01-31');
        $this->assertTrue($bs2027['is_balanced']);
        $this->assertSame(15900000.0, $bs2027['total_assets']);
        $this->assertSame(-100000.0, $bs2027['prior_retained_earnings']);

        // 3. Cek HTTP /reports & /untung-rugi (bahasa sederhana untuk orang awam) & RBAC
        $this->actingAs($this->owner, 'web')
            ->get('/reports?period_month=2026-11')
            ->assertOk()
            ->assertSee('Laporan Untung & Rugi Sederhana')
            ->assertSee('Untung Bersih (Uang Kas)')
            ->assertSee('Estimasi Pembagian Untung 80:20')
            ->assertDontSee('Kontra-Aset')
            ->assertDontSee('KEWAJIBAN + EKUITAS');

        $this->actingAs($this->owner, 'web')->get('/untung-rugi?period_month=2026-11')->assertOk();
        $this->actingAs($this->fotografer, 'web')->get('/reports')->assertForbidden();
    }
}
