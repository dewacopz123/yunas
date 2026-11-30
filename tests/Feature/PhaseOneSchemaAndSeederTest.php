<?php

namespace Tests\Feature;

use App\Models\CoaAccount;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseOneSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    private const EXPECTED_TABLES = [
        'TB_M_CUSTOMERS',
        'TB_M_ROLES',
        'TB_M_USERS',
        'TB_T_ATTENDANCES',
        'TB_M_ASSETS',
        'TB_M_EDITING_CAPACITIES',
        'TB_T_SALE_PAYMENTS',
        'TB_T_RESCHEDULE_REQUESTS',
        'TB_T_DAILY_TASKS',
        'TB_T_ASSET_DEPRECIATIONS',
        'TB_M_PACKAGES',
        'TB_T_SALES',
        'TB_T_KPI_EVALUATIONS',
        'TB_T_PAYROLLS',
        'TB_M_PACKAGE_ITEMS',
        'TB_T_SALE_CHECKLISTS',
        'TB_T_SELECTED_PHOTOS',
        'TB_T_EXPENSES',
        'TB_T_JOURNALS',
        'TB_M_ADDITIONALS',
        'TB_T_SALE_ADDONS',
        'TB_T_PROMO_SHARES',
        'TB_M_PROMOS',
        'TB_T_EXPENSE_ITEMS',
        'TB_M_COA_ACCOUNTS',
        'TB_T_JOURNAL_LINES',
        'TB_M_APP_SETTINGS',
        'TB_T_AUDIT_LOGS',
        'TB_T_PROFIT_SHARING',
    ];

    public function test_all_29_blueprint_tables_exist_without_default_non_blueprint_tables(): void
    {
        $this->assertCount(29, self::EXPECTED_TABLES);

        foreach (self::EXPECTED_TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel blueprint {$table} harus tersedia.");
        }

        foreach (['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'] as $legacyTable) {
            $this->assertFalse(Schema::hasTable($legacyTable), "Tabel bawaan {$legacyTable} tidak boleh ada di luar blueprint.");
        }
    }

    public function test_physical_journal_fks_snapshot_columns_and_timestamp_rules_match_blueprint(): void
    {
        foreach ([
            'TB_T_SALE_PAYMENTS',
            'TB_T_EXPENSES',
            'TB_M_ASSETS',
            'TB_T_ASSET_DEPRECIATIONS',
            'TB_T_PAYROLLS',
            'TB_T_PROFIT_SHARING',
        ] as $journalSourceTable) {
            $this->assertTrue(Schema::hasColumn($journalSourceTable, 'journal_id'), "Kolom journal_id wajib ada pada {$journalSourceTable}.");
        }

        $this->assertTrue(Schema::hasColumns('TB_T_JOURNALS', ['reversed_journal_id', 'is_balanced']));
        $this->assertTrue(Schema::hasColumns('TB_T_SALES', ['package_name_snapshot', 'price_snapshot', 'amount_paid', 'payment_status']));
        $this->assertTrue(Schema::hasColumns('TB_M_CUSTOMERS', ['portal_password', 'legacy_user_id']));

        // Pastikan tabel tanpa timestamps di ERD tidak memiliki created_at/updated_at
        foreach (['TB_M_COA_ACCOUNTS', 'TB_T_ATTENDANCES', 'TB_T_JOURNALS', 'TB_T_PAYROLLS'] as $noTimestampTable) {
            $this->assertFalse(Schema::hasColumn($noTimestampTable, 'created_at'));
            $this->assertFalse(Schema::hasColumn($noTimestampTable, 'updated_at'));
        }
    }

    public function test_role_and_coa_seeders_are_complete_and_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Role::query()->count());
        $this->assertEqualsCanonicalizing(
            ['pemilik', 'manajer', 'fotografer', 'editor', 'keuangan'],
            Role::query()->pluck('role_name')->all()
        );

        $this->assertSame(17, CoaAccount::query()->count());
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '1-101',
            'account_name' => 'Kas Studio',
            'account_type' => 'aset',
            'normal_balance' => 'D',
        ]);
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '1-202',
            'account_type' => 'aset',
            'normal_balance' => 'K',
        ]);
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '2-101',
            'account_type' => 'kwj',
            'normal_balance' => 'K',
        ]);
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '3-201',
            'account_type' => 'eku',
            'normal_balance' => 'D',
        ]);
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '4-103',
            'account_type' => 'pnd',
            'normal_balance' => 'K',
        ]);
        $this->assertDatabaseHas('TB_M_COA_ACCOUNTS', [
            'account_code' => '5-105',
            'account_type' => 'bbn',
            'normal_balance' => 'D',
        ]);
    }

    public function test_composite_unique_constraints_and_foreign_keys_are_enforced(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manajerRoleId = Role::query()->where('role_name', 'manajer')->value('id');
        $fotograferRoleId = Role::query()->where('role_name', 'fotografer')->value('id');

        $evaluator = User::create([
            'role_id' => $manajerRoleId,
            'name' => 'Manajer Studio',
            'username' => 'manajer1',
            'email' => 'manajer@yunas.test',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 3000000,
            'is_active' => true,
        ]);

        $staff = User::create([
            'role_id' => $fotograferRoleId,
            'name' => 'Fotografer Satu',
            'username' => 'foto1',
            'email' => 'foto1@yunas.test',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 2500000,
            'is_active' => true,
        ]);

        // 1. TB_T_ATTENDANCES composite unique (user_id, attendance_date)
        DB::table('TB_T_ATTENDANCES')->insert([
            'user_id' => $staff->id,
            'attendance_date' => '2026-11-01',
            'sync_source' => 'adms',
            'status' => 'hadir',
        ]);
        $this->assertThrows(function () use ($staff): void {
            DB::table('TB_T_ATTENDANCES')->insert([
                'user_id' => $staff->id,
                'attendance_date' => '2026-11-01',
                'sync_source' => 'manual_retry',
                'status' => 'hadir',
            ]);
        }, QueryException::class);

        // 2. TB_T_KPI_EVALUATIONS composite unique (user_id, period_month)
        DB::table('TB_T_KPI_EVALUATIONS')->insert([
            'user_id' => $staff->id,
            'evaluator_id' => $evaluator->id,
            'period_month' => '2026-11',
            'base_score' => 85,
            'appreciation_pts' => 10,
            'total_score' => 95,
            'objection_status' => 'none',
            'major_violation' => false,
            'status' => 'approved',
        ]);
        $this->assertThrows(function () use ($staff, $evaluator): void {
            DB::table('TB_T_KPI_EVALUATIONS')->insert([
                'user_id' => $staff->id,
                'evaluator_id' => $evaluator->id,
                'period_month' => '2026-11',
                'base_score' => 80,
                'appreciation_pts' => 0,
                'total_score' => 80,
                'objection_status' => 'none',
                'major_violation' => false,
                'status' => 'draft',
            ]);
        }, QueryException::class);

        // 3. TB_T_PAYROLLS composite unique (user_id, period_month)
        DB::table('TB_T_PAYROLLS')->insert([
            'user_id' => $staff->id,
            'period_month' => '2026-11',
            'base_salary' => 2500000,
            'bonus_a_omzet' => 200000,
            'bonus_b_kpi' => 150000,
            'total_payout' => 2850000,
            'payment_status' => 'draft',
        ]);
        $this->assertThrows(function () use ($staff): void {
            DB::table('TB_T_PAYROLLS')->insert([
                'user_id' => $staff->id,
                'period_month' => '2026-11',
                'base_salary' => 2500000,
                'bonus_a_omzet' => 0,
                'bonus_b_kpi' => 0,
                'total_payout' => 2500000,
                'payment_status' => 'draft',
            ]);
        }, QueryException::class);

        // 4. TB_T_ASSET_DEPRECIATIONS composite unique (asset_id, period_month)
        $assetId = DB::table('TB_M_ASSETS')->insertGetId([
            'asset_code' => 'AST-001',
            'asset_name' => 'Kamera Studio',
            'requested_by' => $staff->id,
            'acquisition_cost' => 12000000,
            'useful_life_months' => 60,
            'status' => 'aktif',
        ]);
        DB::table('TB_T_ASSET_DEPRECIATIONS')->insert([
            'asset_id' => $assetId,
            'period_month' => '2026-11',
            'depreciation_amount' => 200000,
            'accumulated_amount' => 200000,
            'book_value' => 11800000,
        ]);
        $this->assertThrows(function () use ($assetId): void {
            DB::table('TB_T_ASSET_DEPRECIATIONS')->insert([
                'asset_id' => $assetId,
                'period_month' => '2026-11',
                'depreciation_amount' => 200000,
                'accumulated_amount' => 400000,
                'book_value' => 11600000,
            ]);
        }, QueryException::class);

        // 5. Self-FK TB_T_JOURNALS.reversed_journal_id & FK check pada TB_T_JOURNAL_LINES
        $journalId = DB::table('TB_T_JOURNALS')->insertGetId([
            'journal_code' => 'JRN-001',
            'journal_date' => '2026-11-01',
            'reference_type' => 'payment',
            'created_by' => $evaluator->id,
            'is_balanced' => true,
        ]);
        $reversalId = DB::table('TB_T_JOURNALS')->insertGetId([
            'journal_code' => 'JRN-002',
            'journal_date' => '2026-11-02',
            'reference_type' => 'adj',
            'reversed_journal_id' => $journalId,
            'created_by' => $evaluator->id,
            'is_balanced' => true,
        ]);
        $this->assertSame($journalId, DB::table('TB_T_JOURNALS')->where('id', $reversalId)->value('reversed_journal_id'));

        $kasCoaId = CoaAccount::query()->where('account_code', '1-101')->value('id');
        $this->assertThrows(function () use ($kasCoaId): void {
            DB::table('TB_T_JOURNAL_LINES')->insert([
                'journal_id' => 999999,
                'coa_id' => $kasCoaId,
                'debit' => 50000,
                'credit' => 0,
            ]);
        }, QueryException::class);

        // 6. TB_T_RESCHEDULE_REQUESTS unique sale_id
        $customerId = DB::table('TB_M_CUSTOMERS')->insertGetId([
            'name' => 'Relingga',
            'phone' => '081234567890',
            'source' => 'walk_in',
        ]);
        $saleId = DB::table('TB_T_SALES')->insertGetId([
            'order_code' => 'ORD-0001',
            'invoice_number' => 'INV-0001',
            'customer_id' => $customerId,
            'handled_by' => $evaluator->id,
            'order_source' => 'walk_in',
            'package_name_snapshot' => 'Birthday Silver',
            'price_snapshot' => 650000,
            'total_amount' => 650000,
            'amount_paid' => 50000,
            'payment_status' => 'dp',
        ]);
        DB::table('TB_T_RESCHEDULE_REQUESTS')->insert([
            'sale_id' => $saleId,
            'old_schedule_date' => '2026-11-05',
            'old_schedule_time' => '10:00:00',
            'new_schedule_date' => '2026-11-06',
            'new_schedule_time' => '14:00:00',
            'status' => 'pending',
        ]);
        $this->assertThrows(function () use ($saleId): void {
            DB::table('TB_T_RESCHEDULE_REQUESTS')->insert([
                'sale_id' => $saleId,
                'old_schedule_date' => '2026-11-06',
                'old_schedule_time' => '14:00:00',
                'new_schedule_date' => '2026-11-07',
                'new_schedule_time' => '15:00:00',
                'status' => 'pending',
            ]);
        }, QueryException::class);
    }
}
