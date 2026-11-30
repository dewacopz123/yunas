<?php

namespace App\Services;

use App\Models\CoaAccount;
use App\Models\Expense;
use App\Models\ExpenseItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExpenseService
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function generateExpenseCode(): string
    {
        $next = (int) (Expense::query()->max('id') ?? 0) + 1;
        do {
            $code = 'EXP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = Expense::query()->where('expense_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    /**
     * Buat transaksi pengeluaran multi-item pada TB_T_EXPENSES dan TB_T_EXPENSE_ITEMS.
     *
     * @param  array{
     *   expense_code?: string|null,
     *   expense_date: string,
     *   category: string,
     *   description?: string|null,
     *   input_source?: string,
     *   receipt_file: string,
     * }  $data
     * @param  list<array{coa_code?: string, coa_id?: int, item_name: string, qty: int, unit_price: float|int}>  $items
     */
    public function createExpense(array $data, array $items, int $recordedBy): Expense
    {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Pengeluaran wajib memiliki minimal 1 baris item.');
        }

        return DB::transaction(function () use ($data, $items, $recordedBy): Expense {
            $expense = Expense::create([
                'expense_code' => $data['expense_code'] ?? $this->generateExpenseCode(),
                'recorded_by' => $recordedBy,
                'expense_date' => $data['expense_date'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'input_source' => $data['input_source'] ?? 'new',
                'total_amount' => 0,
                'amount_paid' => 0,
                'payment_status' => 'belum_bayar',
                'receipt_file' => $data['receipt_file'],
                'is_verified' => false,
            ]);

            $total = 0.0;
            foreach ($items as $item) {
                $coaId = $item['coa_id'] ?? CoaAccount::query()->where('account_code', $item['coa_code'] ?? '5-101')->value('id');
                if ($coaId === null) {
                    throw new InvalidArgumentException('Akun COA item pengeluaran tidak ditemukan.');
                }

                $qty = (int) $item['qty'];
                $unitPrice = round((float) $item['unit_price'], 2);
                $amount = round($qty * $unitPrice, 2);
                $total += $amount;

                ExpenseItem::create([
                    'expense_id' => $expense->id,
                    'coa_id' => $coaId,
                    'item_name' => $item['item_name'],
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'amount' => $amount,
                    'is_verified' => false,
                ]);
            }

            $expense->update(['total_amount' => round($total, 2)]);

            return $expense->fresh('items.coaAccount');
        });
    }

    /**
     * Salin pos pengeluaran rutin dari nota/bulan sebelumnya (input_source = copy_prev).
     */
    public function copyFromPreviousExpense(Expense $sourceExpense, string $newExpenseDate, int $recordedBy, ?string $receiptFile = null): Expense
    {
        $sourceExpense->loadMissing('items.coaAccount');

        $items = $sourceExpense->items->map(fn (ExpenseItem $item): array => [
            'coa_id' => $item->coa_id,
            'item_name' => $item->item_name,
            'qty' => $item->qty,
            'unit_price' => (float) $item->unit_price,
        ])->all();

        return $this->createExpense([
            'expense_date' => $newExpenseDate,
            'category' => $sourceExpense->category,
            'description' => "Salin dari {$sourceExpense->expense_code}: {$sourceExpense->description}",
            'input_source' => 'copy_prev',
            'receipt_file' => $receiptFile ?? $sourceExpense->receipt_file,
        ], $items, $recordedBy);
    }

    /**
     * Centang verifikasi per item pengeluaran.
     */
    public function toggleItemVerification(ExpenseItem $item, bool $verified, int $verifierId): ExpenseItem
    {
        $item->update(['is_verified' => $verified]);

        $expense = $item->expense()->with('items')->first();
        if ($expense !== null) {
            $allVerified = $expense->items->every(fn (ExpenseItem $row): bool => $row->is_verified);
            $expense->update([
                'is_verified' => $allVerified,
                'verified_by' => $allVerified ? $verifierId : null,
            ]);
        }

        return $item->fresh();
    }

    /**
     * Verifikasi seluruh item dan nota pengeluaran oleh Manajer/Keuangan.
     */
    public function verifyExpense(Expense $expense, int $verifierId): Expense
    {
        return DB::transaction(function () use ($expense, $verifierId): Expense {
            $expense->items()->update(['is_verified' => true]);
            $expense->update([
                'is_verified' => true,
                'verified_by' => $verifierId,
            ]);

            $this->auditLogService->record(
                $verifierId,
                'verify_expense',
                'TB_T_EXPENSES',
                $expense->id,
                ['is_verified' => false],
                ['is_verified' => true, 'verified_by' => $verifierId]
            );

            return $expense->fresh('items');
        });
    }

    /**
     * Bayar nota pengeluaran (lunas) dan bentuk jurnal double-entry (5-101 / 5-102 D vs 1-101 / 1-102 K).
     */
    public function markPaidAndPostJournal(
        Expense $expense,
        string $paymentMethod,
        int $actorId,
        ?string $journalCode = null,
        ?string $picName = null,
    ): Expense {
        if ($expense->journal_id !== null) {
            throw new InvalidArgumentException("Pengeluaran {$expense->expense_code} sudah memiliki jurnal.");
        }

        $expense->loadMissing('items.coaAccount');
        if ($expense->items->isEmpty()) {
            throw new InvalidArgumentException('Pengeluaran tidak memiliki item.');
        }

        return DB::transaction(function () use ($expense, $paymentMethod, $actorId, $journalCode, $picName): Expense {
            $groupedByCoa = [];
            $totalAmount = 0.0;

            foreach ($expense->items as $item) {
                $amount = round((float) $item->amount, 2);
                $groupedByCoa[$item->coa_id] = ($groupedByCoa[$item->coa_id] ?? 0.0) + $amount;
                $totalAmount += $amount;
            }

            $totalAmount = round($totalAmount, 2);
            $lines = [];
            foreach ($groupedByCoa as $coaId => $sum) {
                $lines[] = [
                    'coa_id' => (int) $coaId,
                    'debit' => round($sum, 2),
                    'credit' => 0,
                ];
            }

            $cashBankCode = $this->journalService->resolveCashOrBankCode($paymentMethod);
            $lines[] = [
                'account_code' => $cashBankCode,
                'debit' => 0,
                'credit' => $totalAmount,
            ];

            $journal = $this->journalService->createBalancedJournal([
                'journal_code' => $journalCode,
                'transaction_code' => $expense->expense_code,
                'journal_date' => $expense->expense_date->toDateString(),
                'reference_type' => 'exp',
                'reference_id' => $expense->id,
                'pic_name' => $picName,
                'description' => "Pengeluaran {$expense->expense_code} ({$expense->category})",
                'created_by' => $actorId,
            ], $lines);

            $expense->update([
                'amount_paid' => $totalAmount,
                'payment_status' => 'lunas',
                'journal_id' => $journal->id,
            ]);

            $this->auditLogService->record(
                $actorId,
                'pay_expense',
                'TB_T_EXPENSES',
                $expense->id,
                ['payment_status' => 'belum_bayar'],
                ['payment_status' => 'lunas', 'journal_id' => $journal->id, 'amount_paid' => $totalAmount]
            );

            return $expense->fresh(['items.coaAccount', 'journal.lines.coaAccount']);
        });
    }
}
