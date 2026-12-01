<?php

namespace Tests\Feature;

use App\Models\CoaAccount;
use App\Models\Role;
use App\Models\User;
use App\Services\GeneralLedgerService;
use App\Services\JournalService;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GeneralLedgerTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $manajer;
    private User $keuangan;
    private User $fotografer;
    private User $editor;
    private JournalService $journalService;
    private GeneralLedgerService $ledgerService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class]);

        $roles = Role::query()->pluck('id', 'role_name');

        $this->owner = User::create(['role_id' => $roles['pemilik'], 'name' => 'Owner GL', 'username' => 'own_gl', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 5000000, 'is_active' => true]);
        $this->manajer = User::create(['role_id' => $roles['manajer'], 'name' => 'Manajer GL', 'username' => 'mgr_gl', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 3500000, 'is_active' => true]);
        $this->keuangan = User::create(['role_id' => $roles['keuangan'], 'name' => 'Keuangan GL', 'username' => 'keu_gl', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2800000, 'is_active' => true]);
        $this->fotografer = User::create(['role_id' => $roles['fotografer'], 'name' => 'Foto GL', 'username' => 'ftg_gl', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2500000, 'is_active' => true]);
        $this->editor = User::create(['role_id' => $roles['editor'], 'name' => 'Editor GL', 'username' => 'edt_gl', 'password' => Hash::make('pw'), 'employment_type' => 'tetap', 'base_salary' => 2500000, 'is_active' => true]);

        $this->journalService = app(JournalService::class);
        $this->ledgerService = app(GeneralLedgerService::class);
    }

    public function test_general_ledger_computes_opening_balance_running_balance_reversals_and_trial_balance(): void
    {
        // Transaksi Oktober 2026 (menjadi Saldo Awal untuk periode November 2026)
        $this->journalService->createBalancedJournal([
            'journal_code' => 'JRN-GL-001',
            'transaction_code' => 'ORD-0001',
            'journal_date' => '2026-10-20',
            'reference_type' => 'payment',
            'description' => 'DP Relingga Oktober',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 500000, 'credit' => 0],
            ['account_code' => '2-101', 'debit' => 0, 'credit' => 500000],
        ]);

        // Transaksi November 2026:
        // 1) Pelunasan Relingga: Kas +1.000.000, DP -500.000, Pendapatan +1.500.000
        $this->journalService->createBalancedJournal([
            'journal_code' => 'JRN-GL-002',
            'transaction_code' => 'ORD-0001',
            'journal_date' => '2026-11-05',
            'reference_type' => 'payment',
            'description' => 'Pelunasan Relingga',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-101', 'debit' => 1000000, 'credit' => 0],
            ['account_code' => '2-101', 'debit' => 500000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 1500000],
        ]);

        // 2) Beban operasional Rp 300.000 via Kas, lalu dibalik dengan jurnal koreksi
        $wrongExp = $this->journalService->createBalancedJournal([
            'journal_code' => 'JRN-GL-003',
            'transaction_code' => 'EXP-0001',
            'journal_date' => '2026-11-10',
            'reference_type' => 'exp',
            'description' => 'Beban salah input',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 300000, 'credit' => 0],
            ['account_code' => '1-101', 'debit' => 0, 'credit' => 300000],
        ]);

        $this->journalService->createReversalJournal($wrongExp, $this->owner->id, 'Duplikat nota', '2026-11-11');

        // 3) Depresiasi non-kas Rp 200.000 (5-105 D / 1-202 Kontra-Aset K)
        $this->journalService->createBalancedJournal([
            'journal_code' => 'JRN-GL-005',
            'transaction_code' => 'AST-001',
            'journal_date' => '2026-11-28',
            'reference_type' => 'depr',
            'description' => 'Depresiasi November',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-105', 'debit' => 200000, 'credit' => 0],
            ['account_code' => '1-202', 'debit' => 0, 'credit' => 200000],
        ]);

        // Cek Buku Besar 1-101 Kas Studio (Normal Debit) periode 2026-11
        $kas = CoaAccount::query()->where('account_code', '1-101')->firstOrFail();
        $kasLedger = $this->ledgerService->buildAccountLedger($kas, '2026-11-01', '2026-11-30');

        $this->assertSame(500000.0, $kasLedger['opening_balance']);
        $this->assertCount(3, $kasLedger['entries']);
        $this->assertSame(1500000.0, $kasLedger['entries'][0]['running_balance']); // 500k + 1.000k
        $this->assertSame(1200000.0, $kasLedger['entries'][1]['running_balance']); // 1.500k - 300k
        $this->assertSame(1500000.0, $kasLedger['entries'][2]['running_balance']); // +300k reversal
        $this->assertSame(1500000.0, $kasLedger['closing_balance']);
        $this->assertSame('D', $kasLedger['closing_side']);

        // Cek Buku Besar 2-101 Uang Muka Pelanggan (Normal Kredit): Saldo awal 500k K, didebit 500k saat pelunasan -> 0
        $dpAcc = CoaAccount::query()->where('account_code', '2-101')->firstOrFail();
        $dpLedger = $this->ledgerService->buildAccountLedger($dpAcc, '2026-11-01', '2026-11-30');
        $this->assertSame(500000.0, $dpLedger['opening_balance']);
        $this->assertSame(0.0, $dpLedger['closing_balance']);

        // Cek Akun Kontra-Aset 1-202 (Normal Kredit)
        $akumDepr = CoaAccount::query()->where('account_code', '1-202')->firstOrFail();
        $akumLedger = $this->ledgerService->buildAccountLedger($akumDepr, '2026-11-01', '2026-11-30');
        $this->assertSame(200000.0, $akumLedger['closing_balance']);
        $this->assertSame('K', $akumLedger['closing_side']);

        // Cek Ringkasan Trial Balance 17 COA harus selalu Seimbang (D == K)
        $summary = $this->ledgerService->buildSummary('2026-11-01', '2026-11-30');
        $this->assertCount(17, $summary['rows']);
        $this->assertTrue($summary['totals']['is_balanced']);
        $this->assertSame($summary['totals']['period_debit'], $summary['totals']['period_credit']);
        $this->assertSame($summary['totals']['closing_debit'], $summary['totals']['closing_credit']);
        $this->assertSame(1700000.0, $summary['totals']['closing_debit']); // Kas 1.5jt + Depr 200k = Pendapatan 1.5jt + AkumDepr 200k
    }

    public function test_general_ledger_http_routes_export_and_role_permissions(): void
    {
        $kas = CoaAccount::query()->where('account_code', '1-101')->firstOrFail();

        // Pemilik, Manajer, Keuangan boleh mengakses Ringkasan Pos (mode sederhana tanpa istilah akuntansi)
        $this->actingAs($this->owner, 'web')
            ->get("/ledger?period_month=2026-11&coa_id={$kas->id}")
            ->assertOk()
            ->assertSee('Ringkasan Dompet & Pos Keuangan')
            ->assertSee('Uang Tunai di Studio')
            ->assertDontSee('1-101')
            ->assertDontSee('Neraca Saldo');

        $this->actingAs($this->manajer, 'web')->get('/ringkasan-kas')->assertOk();
        $this->actingAs($this->keuangan, 'web')->get('/ledger')->assertOk();

        // Fotografer & Editor dilarang mengakses Ringkasan Pos maupun Export
        $this->actingAs($this->fotografer, 'web')->get('/ledger')->assertForbidden();
        $this->actingAs($this->editor, 'web')->get('/ledger')->assertForbidden();
        $this->actingAs($this->fotografer, 'web')->get('/ledger/export')->assertForbidden();

        // Export CSV hanya untuk Keuangan (dalam format bahasa awam)
        $this->actingAs($this->manajer, 'web')->get('/ledger/export')->assertForbidden();
        $this->actingAs($this->owner, 'web')->get('/ledger/export')->assertForbidden();

        $this->actingAs($this->keuangan, 'web')
            ->get("/ledger/export?start_date=2026-11-01&end_date=2026-11-30&coa_id={$kas->id}")
            ->assertOk()
            ->assertSee('Riwayat Uang Tunai di Studio - Yunas Studio');

        $this->actingAs($this->keuangan, 'web')
            ->get('/ledger/export?start_date=2026-11-01&end_date=2026-11-30')
            ->assertOk()
            ->assertSee('Ringkasan Keuangan Sederhana Yunas Studio');
    }
}
