<?php

namespace App\Services;

use App\Models\Additional;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Sale;
use App\Models\SaleAddon;
use App\Models\SaleChecklist;
use App\Models\SalePayment;
use App\Models\SelectedPhoto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SalePaymentService
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function generateOrderCode(): string
    {
        $next = (int) (Sale::query()->max('id') ?? 0) + 1;
        do {
            $code = 'ORD-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = Sale::query()->where('order_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function generatePaymentCode(): string
    {
        $next = (int) (SalePayment::query()->max('id') ?? 0) + 1;
        do {
            $code = 'PAY-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = SalePayment::query()->where('payment_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    /**
     * Buat order baru dan mengunci package_name_snapshot serta price_snapshot.
     *
     * @param  array{
     *   customer_id: int,
     *   package_id?: int|null,
     *   order_code?: string|null,
     *   invoice_number?: string|null,
     *   order_source?: string,
     *   package_name_snapshot?: string|null,
     *   price_snapshot?: float|int|null,
     *   session_date?: string|null,
     *   session_time?: string|null,
     *   discount_amount?: float|int,
     *   additional_fee?: float|int,
     *   note?: string|null,
     * }  $data
     */
    public function createOrder(array $data, int $handledBy): Sale
    {
        return DB::transaction(function () use ($data, $handledBy): Sale {
            $package = isset($data['package_id'])
                ? Package::with('items')->findOrFail($data['package_id'])
                : null;

            $packageNameSnapshot = $data['package_name_snapshot']
                ?? ($package ? "{$package->product_category} {$package->package_tier}" : null);

            $priceSnapshot = isset($data['price_snapshot'])
                ? round((float) $data['price_snapshot'], 2)
                : ($package ? (float) $package->current_price : null);

            if ($packageNameSnapshot === null || $priceSnapshot === null) {
                throw new InvalidArgumentException('Snapshot paket dan harga paket wajib diisi saat membuat order.');
            }

            $discount = round((float) ($data['discount_amount'] ?? 0), 2);
            $additionalFee = round((float) ($data['additional_fee'] ?? 0), 2);
            $totalAmount = max(0.0, round($priceSnapshot - $discount + $additionalFee, 2));

            $orderCode = $data['order_code'] ?? $this->generateOrderCode();
            $invoiceNumber = $data['invoice_number'] ?? ('INV-'.str_replace('ORD-', '', $orderCode));

            $sale = Sale::create([
                'order_code' => $orderCode,
                'invoice_number' => $invoiceNumber,
                'customer_id' => $data['customer_id'],
                'package_id' => $package?->id,
                'handled_by' => $handledBy,
                'order_source' => $data['order_source'] ?? 'walk_in',
                'package_name_snapshot' => $packageNameSnapshot,
                'price_snapshot' => $priceSnapshot,
                'session_date' => $data['session_date'] ?? null,
                'session_time' => $data['session_time'] ?? null,
                'process_status' => 'belum_foto',
                'discount_amount' => $discount,
                'additional_fee' => $additionalFee,
                'total_amount' => $totalAmount,
                'amount_paid' => 0,
                'payment_status' => 'belum_bayar',
                'note' => $data['note'] ?? null,
            ]);

            if ($package !== null) {
                foreach ($package->items as $item) {
                    $category = in_array($item->item_category, ['soft_file', 'cetak', 'busana', 'rias'], true)
                        ? $item->item_category
                        : 'lainnya';

                    SaleChecklist::create([
                        'sale_id' => $sale->id,
                        'item_category' => $category,
                        'item_name' => $item->item_name,
                        'target_qty' => $item->default_qty,
                        'is_completed' => false,
                        'note' => $item->note,
                    ]);
                }
            }

            return $sale->load(['customer', 'package', 'checklists']);
        });
    }

    /**
     * Catat pembayaran baru di TB_T_SALE_PAYMENTS tanpa menimpa riwayat DP,
     * bentuk jurnal otomatis jika status paid, dan hitung ulang TB_T_SALES.
     *
     * @param  array{
     *   payment_code?: string|null,
     *   payment_type: string,
     *   payment_method: string,
     *   amount: float|int,
     *   status?: string,
     *   paid_at?: string|null,
     *   source?: string,
     *   proof_file?: string|null,
     *   gateway_order_id?: string|null,
     *   gateway_token?: string|null,
     *   backfill_key?: string|null,
     *   note?: string|null,
     *   journal_code?: string|null,
     *   pic_name?: string|null,
     * }  $data
     */
    public function recordPayment(Sale $sale, array $data, int $recordedBy): SalePayment
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih besar dari 0.');
        }

        $status = $data['status'] ?? 'paid';
        $paymentType = $data['payment_type'];
        $paymentMethod = $data['payment_method'];

        return DB::transaction(function () use ($sale, $data, $recordedBy, $amount, $status, $paymentType, $paymentMethod): SalePayment {
            $sale->refresh();
            $paidAt = $status === 'paid' ? ($data['paid_at'] ?? now()->toDateTimeString()) : null;

            $priorDpPaid = (float) $sale->payments()
                ->where('status', 'paid')
                ->where('payment_type', 'dp')
                ->sum('amount');

            $payment = SalePayment::create([
                'sale_id' => $sale->id,
                'payment_code' => $data['payment_code'] ?? $this->generatePaymentCode(),
                'payment_type' => $paymentType,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'status' => $status,
                'paid_at' => $paidAt,
                'gateway_order_id' => $data['gateway_order_id'] ?? null,
                'gateway_token' => $data['gateway_token'] ?? null,
                'source' => $data['source'] ?? 'kasir',
                'proof_file' => $data['proof_file'] ?? null,
                'recorded_by' => $recordedBy,
                'backfill_key' => $data['backfill_key'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            if ($status === 'paid') {
                $journal = $this->createJournalForPayment($sale, $payment, $priorDpPaid, $recordedBy, $data['journal_code'] ?? null, $data['pic_name'] ?? null);
                $payment->update(['journal_id' => $journal->id]);

                if (in_array($paymentType, ['lunas', 'pelunasan'], true) && $sale->revenue_recognized_at === null) {
                    $sale->revenue_recognized_at = $paidAt;
                    $sale->save();
                }
            }

            $this->recalculateSalePaymentSummary($sale);

            return $payment->fresh(['journal.lines.coaAccount', 'sale']);
        });
    }

    /**
     * Void pembayaran yang salah dan buat jurnal pembalik tanpa mengubah jurnal lama.
     */
    public function voidPayment(SalePayment $payment, int $actorId, string $reason): SalePayment
    {
        if ($payment->status === 'void') {
            throw new InvalidArgumentException('Pembayaran ini sudah berstatus void.');
        }

        return DB::transaction(function () use ($payment, $actorId, $reason): SalePayment {
            $oldValues = ['status' => $payment->status, 'amount' => (float) $payment->amount];

            $payment->update([
                'status' => 'void',
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            if ($payment->journal_id !== null) {
                $this->journalService->createReversalJournal(
                    $payment->journal,
                    $actorId,
                    "Void {$payment->payment_code}: {$reason}",
                    null,
                    true
                );
            }

            $this->recalculateSalePaymentSummary($payment->sale);

            $this->auditLogService->record(
                $actorId,
                'void_payment',
                'TB_T_SALE_PAYMENTS',
                $payment->id,
                $oldValues,
                ['status' => 'void', 'void_reason' => $reason],
                $reason
            );

            return $payment->fresh(['sale']);
        });
    }

    /**
     * Batalkan order: DP hangus (2-101 D / 4-103 K) atau DP refund (payment refund + 2-101 D / Kas-Bank K).
     */
    public function cancelOrder(
        Sale $sale,
        string $dpResolution,
        int $actorId,
        string $reason,
        string $refundMethod = 'kas',
        ?string $journalDate = null,
    ): Sale {
        if (! in_array($dpResolution, ['hangus', 'refund'], true)) {
            throw new InvalidArgumentException('Resolusi DP batal harus hangus atau refund.');
        }

        return DB::transaction(function () use ($sale, $dpResolution, $actorId, $reason, $refundMethod, $journalDate): Sale {
            $oldStatus = ['process_status' => $sale->process_status, 'payment_status' => $sale->payment_status];

            $activeDp = (float) $sale->payments()
                ->where('status', 'paid')
                ->where('payment_type', 'dp')
                ->sum('amount');

            $refundedSoFar = (float) $sale->payments()
                ->where('status', 'paid')
                ->where('payment_type', 'refund')
                ->sum('amount');

            $remainingDp = max(0.0, round($activeDp - $refundedSoFar, 2));

            if ($remainingDp > 0) {
                if ($dpResolution === 'hangus') {
                    $this->journalService->createBalancedJournal([
                        'transaction_code' => $sale->order_code,
                        'journal_date' => $journalDate ?? now()->toDateString(),
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'pic_name' => $sale->customer?->name,
                        'description' => "Pembatalan {$sale->order_code} - DP Hangus",
                        'created_by' => $actorId,
                    ], [
                        ['account_code' => '2-101', 'debit' => $remainingDp, 'credit' => 0],
                        ['account_code' => '4-103', 'debit' => 0, 'credit' => $remainingDp],
                    ]);
                } else {
                    $this->recordPayment($sale, [
                        'payment_type' => 'refund',
                        'payment_method' => $refundMethod,
                        'amount' => $remainingDp,
                        'status' => 'paid',
                        'paid_at' => ($journalDate ?? now()->toDateString()).' 12:00:00',
                        'source' => 'kasir',
                        'note' => "Refund DP pembatalan {$sale->order_code}: {$reason}",
                    ], $actorId);
                }
            }

            $sale->refresh();
            $sale->update([
                'process_status' => 'batal',
                'payment_status' => 'batal',
            ]);

            $this->recalculateSalePaymentSummary($sale);

            $this->auditLogService->record(
                $actorId,
                'cancel_order',
                'TB_T_SALES',
                $sale->id,
                $oldStatus,
                ['process_status' => 'batal', 'payment_status' => 'batal', 'dp_resolution' => $dpResolution],
                $reason
            );

            return $sale->fresh(['payments', 'customer']);
        });
    }

    /**
     * Hitung ulang amount_paid dan payment_status hanya dari baris TB_T_SALE_PAYMENTS berstatus paid.
     */
    public function recalculateSalePaymentSummary(Sale $sale): Sale
    {
        $paidRows = $sale->payments()->where('status', 'paid')->get();

        $netPaid = 0.0;
        foreach ($paidRows as $row) {
            if ($row->payment_type === 'refund') {
                $netPaid -= (float) $row->amount;
            } else {
                $netPaid += (float) $row->amount;
            }
        }

        $netPaid = max(0.0, round($netPaid, 2));

        $paymentStatus = $sale->payment_status;
        if ($sale->process_status === 'batal' || $sale->payment_status === 'batal') {
            $paymentStatus = 'batal';
        } elseif ($netPaid <= 0) {
            $paymentStatus = 'belum_bayar';
        } elseif ($netPaid < (float) $sale->total_amount) {
            $paymentStatus = 'dp';
        } else {
            $paymentStatus = 'lunas';
        }

        $sale->update([
            'amount_paid' => $netPaid,
            'payment_status' => $paymentStatus,
        ]);

        return $sale->fresh();
    }

    /**
     * Pencarian foto pilihan pada portal pelanggan (file_url, print_size, note, selection_type, status).
     */
    public function searchSelectedPhotos(
        Sale $sale,
        ?string $keyword = null,
        ?string $selectionType = null,
        ?string $status = null,
    ): Collection {
        $query = SelectedPhoto::query()->where('sale_id', $sale->id);

        if ($keyword !== null && trim($keyword) !== '') {
            $term = '%'.trim($keyword).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('file_url', 'like', $term)
                    ->orWhere('print_size', 'like', $term)
                    ->orWhere('note', 'like', $term);
            });
        }

        if ($selectionType !== null && $selectionType !== '') {
            $query->where('selection_type', $selectionType);
        }

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->orderBy('id')->get();
    }

    /**
     * Tambah permintaan add-on dari kasir atau portal pelanggan (mengunci harga saat request).
     */
    public function requestAddon(
        Sale $sale,
        Additional $additional,
        int $qty,
        string $source = 'portal_customer',
        ?int $reviewerId = null,
    ): SaleAddon {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah add-on harus minimal 1.');
        }

        return DB::transaction(function () use ($sale, $additional, $qty, $source, $reviewerId): SaleAddon {
            $unitPrice = round((float) $additional->current_price, 2);
            $subtotal = round($unitPrice * $qty, 2);
            $isKasir = $source === 'kasir';

            $addon = SaleAddon::create([
                'sale_id' => $sale->id,
                'additional_id' => $additional->id,
                'item_name_snapshot' => $additional->name,
                'qty' => $qty,
                'unit_price_snapshot' => $unitPrice,
                'subtotal' => $subtotal,
                'request_source' => $source,
                'request_status' => $isKasir ? 'approved' : 'pending',
                'reviewed_by' => $isKasir ? $reviewerId : null,
                'reviewed_at' => $isKasir ? now() : null,
            ]);

            if ($isKasir) {
                $this->syncApprovedAddonsToSale($sale);
            }

            return $addon;
        });
    }

    /**
     * Review & approve/reject pengajuan add-on oleh Keuangan/Admin.
     */
    public function reviewAddon(SaleAddon $addon, string $decision, int $reviewerId, ?string $adminNote = null): SaleAddon
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Keputusan review add-on harus approved atau rejected.');
        }

        return DB::transaction(function () use ($addon, $decision, $reviewerId, $adminNote): SaleAddon {
            $oldStatus = $addon->request_status;

            $addon->update([
                'request_status' => $decision,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'admin_note' => $adminNote,
            ]);

            $this->syncApprovedAddonsToSale($addon->sale);

            $this->auditLogService->record(
                $reviewerId,
                'review_addon',
                'TB_T_SALE_ADDONS',
                $addon->id,
                ['request_status' => $oldStatus],
                ['request_status' => $decision],
                $adminNote
            );

            return $addon->fresh('sale');
        });
    }

    private function syncApprovedAddonsToSale(Sale $sale): void
    {
        $approvedSum = round((float) $sale->addons()->where('request_status', 'approved')->sum('subtotal'), 2);
        $totalAmount = max(0.0, round((float) $sale->price_snapshot - (float) $sale->discount_amount + $approvedSum, 2));

        $sale->update([
            'additional_fee' => $approvedSum,
            'total_amount' => $totalAmount,
        ]);

        $this->recalculateSalePaymentSummary($sale);
    }

    private function createJournalForPayment(
        Sale $sale,
        SalePayment $payment,
        float $priorDpPaid,
        int $actorId,
        ?string $journalCode,
        ?string $picName,
    ) {
        $cashBankCode = $this->journalService->resolveCashOrBankCode($payment->payment_method);
        $amount = (float) $payment->amount;
        $journalDate = $payment->paid_at?->toDateString() ?? now()->toDateString();

        $lines = match ($payment->payment_type) {
            'dp' => [
                ['account_code' => $cashBankCode, 'debit' => $amount, 'credit' => 0],
                ['account_code' => '2-101', 'debit' => 0, 'credit' => $amount],
            ],
            'lunas' => [
                ['account_code' => $cashBankCode, 'debit' => $amount, 'credit' => 0],
                ['account_code' => '4-101', 'debit' => 0, 'credit' => $amount],
            ],
            'pelunasan' => $priorDpPaid > 0
                ? [
                    ['account_code' => $cashBankCode, 'debit' => $amount, 'credit' => 0],
                    ['account_code' => '2-101', 'debit' => $priorDpPaid, 'credit' => 0],
                    ['account_code' => '4-101', 'debit' => 0, 'credit' => round($amount + $priorDpPaid, 2)],
                ]
                : [
                    ['account_code' => $cashBankCode, 'debit' => $amount, 'credit' => 0],
                    ['account_code' => '4-101', 'debit' => 0, 'credit' => $amount],
                ],
            'tambahan' => [
                ['account_code' => $cashBankCode, 'debit' => $amount, 'credit' => 0],
                ['account_code' => '4-102', 'debit' => 0, 'credit' => $amount],
            ],
            'refund' => [
                ['account_code' => '2-101', 'debit' => $amount, 'credit' => 0],
                ['account_code' => $cashBankCode, 'debit' => 0, 'credit' => $amount],
            ],
            default => throw new InvalidArgumentException("Tipe pembayaran [{$payment->payment_type}] tidak dikenali."),
        };

        return $this->journalService->createBalancedJournal([
            'journal_code' => $journalCode,
            'transaction_code' => $sale->order_code,
            'journal_date' => $journalDate,
            'reference_type' => 'payment',
            'reference_id' => $payment->id,
            'pic_name' => $picName ?? Customer::query()->where('id', $sale->customer_id)->value('name'),
            'description' => "Pembayaran {$payment->payment_type} {$sale->order_code} ({$payment->payment_code})",
            'created_by' => $actorId,
        ], $lines);
    }
}
