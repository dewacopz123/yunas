<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\Role;
use App\Models\User;
use App\Services\AssetService;
use App\Services\JournalService;
use App\Services\ProfitSharingService;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class PhaseThreeAssetJournalProfitSharingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $manajer;
    private User $keuangan;
    private AssetService $assetService;
    private JournalService $journalService;
    private ProfitSharingService $profitSharingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class]);

        $roles = Role::query()->pluck('id', 'role_name');

        $this->owner = User::create([
            'role_id' => $roles['pemilik'],
            'name' => 'Owner Yunas',
            'username' => 'owner_t3',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 5000000,
            'is_active' => true,
        ]);

        $this->manajer = User::create([
            'role_id' => $roles['manajer'],
            'name' => 'Manajer Yunas',
            'username' => 'manajer_t3',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 3500000,
            'is_active' => true,
        ]);

        $this->keuangan = User::create([
            'role_id' => $roles['keuangan'],
            'name' => 'Keuangan Yunas',
            'username' => 'keuangan_t3',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 2800000,
            'is_active' => true,
        ]);

        $this->assetService = app(AssetService::class);
        $this->journalService = app(JournalService::class);
        $this->profitSharingService = app(ProfitSharingService::class);
    }

    public function test_asset_approval_straight_line_60_months_depreciation_and_journal_immutability(): void
    {
        $asset = $this->assetService->requestAsset([
            'asset_code' => 'AST-001',
            'asset_name' => 'Kamera Sony A7 IV',
            'acquisition_cost' => 12000000,
            'useful_life_months' => 60,
        ], $this->manajer->id);

        // Non-owner tidak boleh approve aset via HTTP
        $this->actingAs($this->keuangan, 'web')
            ->post("/assets/{$asset->id}/approve")
            ->assertForbidden();

        // Owner menyetujui aset
        $approved = $this->assetService->approveAsset($asset, $this->owner->id, '2026-10-01');
        $this->assertSame('aktif', $approved->status);
        $this->assertNotNull($approved->journal_id);

        $assetLines = $approved->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('12000000.00', $assetLines['1-201']->debit);
        $this->assertSame('12000000.00', $assetLines['3-101']->credit);

        // Depresiasi garis lurus 12.000.000 / 60 = 200.000
        $depr = $this->assetService->recordMonthlyDepreciation($approved, '2026-10', $this->keuangan->id, '2026-10-31');
        $this->assertSame('200000.00', $depr->depreciation_amount);
        $this->assertSame('11800000.00', $depr->book_value);

        $deprLines = $depr->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('200000.00', $deprLines['5-105']->debit);
        $this->assertSame('200000.00', $deprLines['1-202']->credit);

        // Immutability jurnal & jurnal pembalik
        $this->assertThrows(fn () => $depr->journal->update(['description' => 'Diubah']), LogicException::class);
        $this->assertThrows(fn () => $depr->journal->delete(), LogicException::class);

        $reversal = $this->journalService->createReversalJournal($depr->journal, $this->owner->id, 'Koreksi salah bulan', '2026-10-31');
        $this->assertSame($depr->journal_id, $reversal->reversed_journal_id);
        $this->assertDatabaseHas('TB_T_AUDIT_LOGS', [
            'action' => 'reverse_journal',
            'entity_id' => $reversal->id,
        ]);
    }

    public function test_october_2026_reconciliation_excludes_non_cash_depreciation_and_exports_bap(): void
    {
        // Pendapatan Oktober 2026: Rp 24.720.000
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-10-15',
            'reference_type' => 'sale',
            'description' => 'Rekap Omzet Jasa Foto Oktober 2026',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '1-102', 'debit' => 24720000, 'credit' => 0],
            ['account_code' => '4-101', 'debit' => 0, 'credit' => 24720000],
        ]);

        // Pengeluaran Kas Oktober 2026: Rp 13.454.424 + Potongan Kehadiran Rp 130.000 = Rp 13.584.424
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-10-20',
            'reference_type' => 'exp',
            'description' => 'Rekap Beban Operasional & Kehadiran Oktober 2026',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 13454424, 'credit' => 0],
            ['account_code' => '5-103', 'debit' => 130000, 'credit' => 0],
            ['account_code' => '1-102', 'debit' => 0, 'credit' => 13584424],
        ]);

        // Beban Depresiasi Non-Kas (5-105): Rp 500.000 -> TIDAK BOLEH memotong Laba Kas!
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-10-31',
            'reference_type' => 'depr',
            'description' => 'Depresiasi Non-Kas Oktober 2026',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-105', 'debit' => 500000, 'credit' => 0],
            ['account_code' => '1-202', 'debit' => 0, 'credit' => 500000],
        ]);

        $draft = $this->profitSharingService->calculateAndSaveDraft('2026-10');

        $this->assertSame('24720000.00', $draft->total_revenue);
        $this->assertSame('13584424.00', $draft->total_cash_expense);
        $this->assertSame('11135576.00', $draft->cash_profit);
        $this->assertSame('8908461.00', $draft->owner_share_80);
        $this->assertSame('2227115.00', $draft->manager_share_20);
        $this->assertSame('draft', $draft->status);

        $final = $this->profitSharingService->finalizeBap($draft, $this->owner->id, '2026-10-31');
        $this->assertSame('final', $final->status);
        $this->assertNotNull($final->journal_id);

        $bapLines = $final->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('8908461.00', $bapLines['3-201']->debit);
        $this->assertSame('2227115.00', $bapLines['3-202']->debit);
        $this->assertSame('11135576.00', $bapLines['1-102']->credit);

        // Export Excel CSV & Cetak BAP via HTTP
        $this->actingAs($this->keuangan, 'web')
            ->get('/profit-sharing/2026-10/export')
            ->assertOk()
            ->assertSee('11135576.00');

        $this->actingAs($this->manajer, 'web')
            ->get("/profit-sharing/{$final->id}/bap")
            ->assertOk()
            ->assertSee('8.908.461')
            ->assertSee('2.227.115');

        // Skenario bulan rugi -> status rugi_tanpa_bagi_hasil
        $this->journalService->createBalancedJournal([
            'journal_date' => '2026-11-10',
            'reference_type' => 'exp',
            'description' => 'Beban Besar November',
            'created_by' => $this->keuangan->id,
        ], [
            ['account_code' => '5-101', 'debit' => 3000000, 'credit' => 0],
            ['account_code' => '1-101', 'debit' => 0, 'credit' => 3000000],
        ]);

        $lossDraft = $this->profitSharingService->calculateAndSaveDraft('2026-11');
        $this->assertSame('rugi_tanpa_bagi_hasil', $lossDraft->status);
        $this->assertSame('0.00', $lossDraft->owner_share_80);
        $this->assertSame('0.00', $lossDraft->manager_share_20);
    }

    public function test_journal_displays_debit_and_credit_account_fields_and_creates_manual_entry(): void
    {
        $kasId = \App\Models\CoaAccount::query()->where('account_code', '1-101')->value('id');
        $modalId = \App\Models\CoaAccount::query()->where('account_code', '3-101')->value('id');

        // Hanya peran keuangan yang boleh membuat jurnal manual lewat form
        $this->actingAs($this->manajer, 'web')->post('/journals', [
            'journal_date' => '2026-11-30',
            'reference_type' => 'adj',
            'debit_coa_id' => $kasId,
            'credit_coa_id' => $modalId,
            'amount' => 1000000,
            'description' => 'Setoran modal tambahan',
        ])->assertForbidden();

        // Akun debit dan kredit tidak boleh sama
        $this->actingAs($this->keuangan, 'web')->post('/journals', [
            'journal_date' => '2026-11-30',
            'reference_type' => 'adj',
            'debit_coa_id' => $kasId,
            'credit_coa_id' => $kasId,
            'amount' => 500000,
            'description' => 'Invalid sama akun',
        ])->assertSessionHasErrors('credit_coa_id');

        // Keuangan mencatat jurnal dengan field debit_coa_id & credit_coa_id
        $this->actingAs($this->keuangan, 'web')->post('/journals', [
            'journal_date' => '2026-11-30',
            'reference_type' => 'adj',
            'debit_coa_id' => $kasId,
            'credit_coa_id' => $modalId,
            'amount' => 1500000,
            'transaction_code' => 'ADJ-001',
            'pic_name' => 'Owner Yunas',
            'description' => 'Setoran tambahan kas studio',
        ])->assertRedirect('/journals');

        $journal = Journal::with('lines.coaAccount')->latest('id')->firstOrFail();
        $this->assertTrue($journal->is_balanced);
        $this->assertCount(1, $journal->debitLines());
        $this->assertCount(1, $journal->creditLines());
        $this->assertSame('1-101', $journal->debitLines()->first()->coaAccount->account_code);
        $this->assertSame('3-101', $journal->creditLines()->first()->coaAccount->account_code);

        $this->assertDatabaseHas('TB_T_AUDIT_LOGS', [
            'action' => 'create_manual_journal',
            'entity_id' => $journal->id,
        ]);

        // Halaman /journals menampilkan kolom Debit Account & Credit Account
        $this->actingAs($this->keuangan, 'web')
            ->get('/journals')
            ->assertOk()
            ->assertSee('Debit Account')
            ->assertSee('Credit Account')
            ->assertSee('Kas Studio')
            ->assertSee('Modal Pemilik')
            ->assertSee('1.500.000');
    }
}
