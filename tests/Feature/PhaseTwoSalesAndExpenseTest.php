<?php

namespace Tests\Feature;

use App\Models\Additional;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SelectedPhoto;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\SalePaymentService;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseTwoSalesAndExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $keuangan;
    private User $manajer;
    private SalePaymentService $saleService;
    private ExpenseService $expenseService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class]);

        $keuanganRole = Role::query()->where('role_name', 'keuangan')->firstOrFail();
        $manajerRole = Role::query()->where('role_name', 'manajer')->firstOrFail();

        $this->keuangan = User::create([
            'role_id' => $keuanganRole->id,
            'name' => 'Admin Keuangan',
            'username' => 'keuangan_test',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 2800000,
            'is_active' => true,
        ]);

        $this->manajer = User::create([
            'role_id' => $manajerRole->id,
            'name' => 'Manajer Test',
            'username' => 'manajer_test',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 3500000,
            'is_active' => true,
        ]);

        $this->saleService = app(SalePaymentService::class);
        $this->expenseService = app(ExpenseService::class);
    }

    public function test_uat_ord_0001_to_0003_snapshot_lock_and_auto_journals(): void
    {
        $silver = Package::create([
            'product_category' => 'Birthday',
            'package_tier' => 'Silver',
            'current_price' => 650000,
            'max_photos_for_edit' => 20,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);
        $gold = Package::create([
            'product_category' => 'Birthday',
            'package_tier' => 'Gold',
            'current_price' => 800000,
            'max_photos_for_edit' => 30,
            'duration_minutes' => 90,
            'is_active' => true,
        ]);
        $bronze = Package::create([
            'product_category' => 'Birthday',
            'package_tier' => 'Bronze',
            'current_price' => 300000,
            'max_photos_for_edit' => 10,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $relingga = Customer::create(['name' => 'Relingga', 'phone' => '0811111111', 'source' => 'walk_in']);
        $fadli = Customer::create(['name' => 'Fadli', 'phone' => '0822222222', 'source' => 'walk_in']);
        $ilham = Customer::create(['name' => 'Ilham', 'phone' => '0833333333', 'source' => 'walk_in']);

        $ord1 = $this->saleService->createOrder([
            'customer_id' => $relingga->id,
            'package_id' => $silver->id,
            'order_code' => 'ORD-0001',
        ], $this->manajer->id);

        // Ubah harga master paket; snapshot pada ORD-0001 tidak boleh ikut berubah
        $silver->update(['current_price' => 950000]);
        $this->assertSame('650000.00', $ord1->fresh()->price_snapshot);

        // JRN-001: ORD-0001 DP Rp 50.000
        $dp1 = $this->saleService->recordPayment($ord1, [
            'payment_type' => 'dp',
            'payment_method' => 'kas',
            'amount' => 50000,
            'paid_at' => '2026-10-01 10:00:00',
            'journal_code' => 'JRN-001',
        ], $this->keuangan->id);

        $this->assertSame('dp', $ord1->fresh()->payment_status);
        $this->assertSame('50000.00', $ord1->fresh()->amount_paid);
        $this->assertDatabaseHas('TB_T_JOURNAL_LINES', ['journal_id' => $dp1->journal_id, 'debit' => 50000, 'credit' => 0]);

        // JRN-002: ORD-0002 Lunas di awal Rp 800.000
        $ord2 = $this->saleService->createOrder([
            'customer_id' => $fadli->id,
            'package_id' => $gold->id,
            'order_code' => 'ORD-0002',
        ], $this->manajer->id);

        $lunas2 = $this->saleService->recordPayment($ord2, [
            'payment_type' => 'lunas',
            'payment_method' => 'kas',
            'amount' => 800000,
            'paid_at' => '2026-10-02 11:00:00',
            'journal_code' => 'JRN-002',
        ], $this->keuangan->id);

        $this->assertSame('lunas', $ord2->fresh()->payment_status);
        $this->assertSame('800000.00', $ord2->fresh()->amount_paid);
        $this->assertNotNull($lunas2->journal_id);

        // JRN-003: ORD-0001 Pelunasan Rp 600.000 (1-101 D 600k + 2-101 D 50k / 4-101 K 650k)
        $pelunasan1 = $this->saleService->recordPayment($ord1, [
            'payment_type' => 'pelunasan',
            'payment_method' => 'kas',
            'amount' => 600000,
            'paid_at' => '2026-10-03 14:00:00',
            'journal_code' => 'JRN-003',
        ], $this->keuangan->id);

        $this->assertSame('lunas', $ord1->fresh()->payment_status);
        $this->assertSame('650000.00', $ord1->fresh()->amount_paid);
        // Histori DP tidak tertimpa: terdapat 2 baris payment pada ORD-0001
        $this->assertSame(2, $ord1->payments()->count());
        $jrn3Lines = $pelunasan1->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('600000.00', $jrn3Lines['1-101']->debit);
        $this->assertSame('50000.00', $jrn3Lines['2-101']->debit);
        $this->assertSame('650000.00', $jrn3Lines['4-101']->credit);

        // JRN-004 & JRN-005: ORD-0003 DP 150k -> Pelunasan 150k
        $ord3 = $this->saleService->createOrder([
            'customer_id' => $ilham->id,
            'package_id' => $bronze->id,
            'order_code' => 'ORD-0003',
        ], $this->manajer->id);

        $this->saleService->recordPayment($ord3, [
            'payment_type' => 'dp',
            'payment_method' => 'kas',
            'amount' => 150000,
            'paid_at' => '2026-10-04 10:00:00',
            'journal_code' => 'JRN-004',
        ], $this->keuangan->id);

        $this->saleService->recordPayment($ord3, [
            'payment_type' => 'pelunasan',
            'payment_method' => 'kas',
            'amount' => 150000,
            'paid_at' => '2026-10-05 15:00:00',
            'journal_code' => 'JRN-005',
        ], $this->keuangan->id);

        $this->assertSame('lunas', $ord3->fresh()->payment_status);
        $this->assertSame('300000.00', $ord3->fresh()->amount_paid);
    }

    public function test_cancellation_dp_hangus_refund_void_and_portal_photo_search(): void
    {
        $pkg = Package::create([
            'product_category' => 'Wisuda',
            'package_tier' => 'Standard',
            'current_price' => 500000,
            'max_photos_for_edit' => 15,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Nadia',
            'phone' => '0844444444',
            'portal_password' => Hash::make('portal123'),
            'source' => 'web_booking',
        ]);

        $saleHangus = $this->saleService->createOrder(['customer_id' => $customer->id, 'package_id' => $pkg->id], $this->manajer->id);
        $this->saleService->recordPayment($saleHangus, [
            'payment_type' => 'dp',
            'payment_method' => 'transfer',
            'amount' => 100000,
            'paid_at' => '2026-10-10 09:00:00',
        ], $this->keuangan->id);

        $this->saleService->cancelOrder($saleHangus, 'hangus', $this->keuangan->id, 'Batal sepihak H-1', 'transfer', '2026-10-11');
        $this->assertSame('batal', $saleHangus->fresh()->payment_status);
        $this->assertDatabaseHas('TB_T_JOURNALS', ['reference_type' => 'sale', 'reference_id' => $saleHangus->id]);

        // Test Void payment membuat jurnal pembalik & hitung ulang amount_paid
        $saleVoid = $this->saleService->createOrder(['customer_id' => $customer->id, 'package_id' => $pkg->id], $this->manajer->id);
        $payment = $this->saleService->recordPayment($saleVoid, [
            'payment_type' => 'dp',
            'payment_method' => 'kas',
            'amount' => 200000,
        ], $this->keuangan->id);
        $this->saleService->voidPayment($payment, $this->keuangan->id, 'Salah nominal');
        $this->assertSame('void', $payment->fresh()->status);
        $this->assertSame('0.00', $saleVoid->fresh()->amount_paid);
        $this->assertSame('belum_bayar', $saleVoid->fresh()->payment_status);
        $this->assertDatabaseHas('TB_T_JOURNALS', ['reversed_journal_id' => $payment->journal_id]);

        // Test Portal Foto Search & Add-on Approval
        SelectedPhoto::create([
            'sale_id' => $saleVoid->id,
            'file_url' => 'https://drive.test/IMG_001.jpg',
            'selection_type' => 'edit',
            'qty' => 1,
            'status' => 'submitted',
            'note' => 'Haluskan background',
            'created_at' => now(),
        ]);
        SelectedPhoto::create([
            'sale_id' => $saleVoid->id,
            'file_url' => 'https://drive.test/IMG_002_PRINT.jpg',
            'selection_type' => 'print',
            'print_size' => '10R',
            'qty' => 2,
            'status' => 'approved',
            'created_at' => now(),
        ]);

        $this->post('/portal/login', ['phone' => '0844444444', 'password' => 'portal123'])
            ->assertRedirect('/portal');

        $this->get("/portal?sale_id={$saleVoid->id}&q=IMG_002")
            ->assertOk()
            ->assertSee('IMG_002_PRINT.jpg')
            ->assertDontSee('IMG_001.jpg');

        // Pelanggan tidak boleh mengakses halaman internal
        $this->get('/sales')->assertRedirect('/login');

        $addon = Additional::create(['name' => 'Balon Tiup', 'current_price' => 50000, 'is_active' => true]);
        $requested = $this->saleService->requestAddon($saleVoid, $addon, 2, 'portal_customer');
        $this->assertSame('pending', $requested->request_status);
        $this->saleService->reviewAddon($requested, 'approved', $this->keuangan->id, 'OK');
        $this->assertSame('100000.00', $saleVoid->fresh()->additional_fee);
        $this->assertSame('600000.00', $saleVoid->fresh()->total_amount);
    }

    public function test_uat_exp_0001_copy_previous_and_freelance_expense(): void
    {
        $exp1 = $this->expenseService->createExpense([
            'expense_code' => 'EXP-0001',
            'expense_date' => '2026-10-06 13:00:00',
            'category' => 'Operasional Studio',
            'description' => 'Hasan - Beli Kabel',
            'receipt_file' => 'nota-exp-0001.jpg',
        ], [
            ['coa_code' => '5-101', 'item_name' => 'Beli Kabel', 'qty' => 6, 'unit_price' => 33500],
        ], $this->manajer->id);

        $this->assertSame('201000.00', $exp1->total_amount);
        $this->expenseService->verifyExpense($exp1, $this->manajer->id);
        $paid = $this->expenseService->markPaidAndPostJournal($exp1, 'kas', $this->keuangan->id, 'JRN-006', 'Hasan');

        $this->assertSame('lunas', $paid->payment_status);
        $this->assertNotNull($paid->journal_id);
        $lines = $paid->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('201000.00', $lines['5-101']->debit);
        $this->assertSame('201000.00', $lines['1-101']->credit);

        // Salin bulan lalu
        $copied = $this->expenseService->copyFromPreviousExpense($exp1, '2026-11-06 10:00:00', $this->manajer->id);
        $this->assertSame('copy_prev', $copied->input_source);
        $this->assertFalse($copied->is_verified);
        $this->assertSame('201000.00', $copied->total_amount);

        // Freelance (5-102)
        $freelance = $this->expenseService->createExpense([
            'expense_date' => '2026-10-12 17:00:00',
            'category' => 'Tenaga Lepas',
            'description' => 'Upah Fotografer Event',
            'receipt_file' => 'kwitansi-fl.jpg',
        ], [
            ['coa_code' => '5-102', 'item_name' => 'Upah Harian Fotografer', 'qty' => 1, 'unit_price' => 250000],
        ], $this->keuangan->id);

        $paidFl = $this->expenseService->markPaidAndPostJournal($freelance, 'transfer', $this->keuangan->id);
        $flLines = $paidFl->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('250000.00', $flLines['5-102']->debit);
        $this->assertSame('250000.00', $flLines['1-102']->credit);
    }

    public function test_multi_item_expense_master_detail_http_flow_and_per_item_verification(): void
    {
        $response = $this->actingAs($this->manajer, 'web')->post('/expenses', [
            'expense_date' => '2026-11-30 10:00:00',
            'category' => 'Belanja Operasional & Event',
            'description' => 'Pembelian multi-barang studio',
            'receipt_file' => 'nota-multi-01.jpg',
            'items' => [
                ['coa_code' => '5-101', 'item_name' => 'Kertas Foto A4', 'qty' => 2, 'unit_price' => 85000],
                ['coa_code' => '5-101', 'item_name' => 'Lakban Gaffer', 'qty' => 1, 'unit_price' => 60000],
                ['coa_code' => '5-102', 'item_name' => 'Upah Asisten Freelance', 'qty' => 1, 'unit_price' => 200000],
            ],
        ]);

        $response->assertRedirect();

        $expense = \App\Models\Expense::with('items')->latest('id')->firstOrFail();
        $this->assertSame('430000.00', $expense->total_amount);
        $this->assertCount(3, $expense->items);
        $this->assertFalse($expense->is_verified);

        // Halaman master-detail menampilkan header dan semua rincian barang
        $this->actingAs($this->keuangan, 'web')
            ->get("/expenses?open={$expense->id}")
            ->assertOk()
            ->assertSee($expense->expense_code)
            ->assertSee('3 barang')
            ->assertSee('Kertas Foto A4')
            ->assertSee('Lakban Gaffer')
            ->assertSee('Upah Asisten Freelance');

        // Verifikasi per item: header tetap belum verified sampai seluruh 3 item dicentang
        $this->actingAs($this->manajer, 'web')->post("/expense-items/{$expense->items[0]->id}/toggle-verify")->assertRedirect();
        $this->actingAs($this->manajer, 'web')->post("/expense-items/{$expense->items[1]->id}/toggle-verify")->assertRedirect();
        $this->assertFalse($expense->fresh()->is_verified);

        $this->actingAs($this->manajer, 'web')->post("/expense-items/{$expense->items[2]->id}/toggle-verify")->assertRedirect();
        $this->assertTrue($expense->fresh()->is_verified);

        // Bayar via transfer: membentuk jurnal 3 baris (5-101 D 230k + 5-102 D 200k / 1-102 K 430k)
        $this->actingAs($this->keuangan, 'web')
            ->post("/expenses/{$expense->id}/pay", ['payment_method' => 'transfer'])
            ->assertRedirect();

        $paid = $expense->fresh(['journal.lines.coaAccount']);
        $this->assertSame('lunas', $paid->payment_status);
        $lines = $paid->journal->lines->keyBy(fn ($l) => $l->coaAccount->account_code);
        $this->assertSame('230000.00', $lines['5-101']->debit);
        $this->assertSame('200000.00', $lines['5-102']->debit);
        $this->assertSame('430000.00', $lines['1-102']->credit);
    }
}
