<?php

namespace App\Services;

use App\Models\CoaAccount;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\ProfitSharing;
use App\Models\SalePayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JournalService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Petakan metode pembayaran ke kode COA Kas (1-101) atau Bank Studio (1-102).
     */
    public function resolveCashOrBankCode(string $paymentMethod): string
    {
        return $paymentMethod === 'kas' ? '1-101' : '1-102';
    }

    /**
     * Hasilkan kode jurnal berurutan (JRN-001, JRN-002, dst.) dengan penguncian baris transaksi.
     */
    public function generateJournalCode(): string
    {
        $lastId = (int) (Journal::query()->orderByDesc('id')->lockForUpdate()->value('id') ?? 0);
        $next = $lastId + 1;

        do {
            $code = 'JRN-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $exists = Journal::query()->where('journal_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    /**
     * Cek apakah periode bulan YYYY-MM sudah ditutup (BAP Bagi Hasil berstatus final).
     */
    public function isPeriodLocked(string $journalDate): bool
    {
        $periodMonth = Carbon::parse($journalDate)->format('Y-m');

        return ProfitSharing::query()
            ->where('period_month', $periodMonth)
            ->where('status', 'final')
            ->exists();
    }

    /**
     * Buat entri jurnal double-entry berimbang (SUM(debit) == SUM(credit)) dengan presisi bcmath.
     *
     * @param  array{
     *   journal_code?: string|null,
     *   transaction_code?: string|null,
     *   journal_date: string,
     *   reference_type: string,
     *   reference_id?: int|null,
     *   reversed_journal_id?: int|null,
     *   pic_name?: string|null,
     *   description?: string|null,
     *   created_by: int,
     * }  $header
     * @param  list<array{account_code?: string, coa_id?: int, debit?: float|int|string, credit?: float|int|string}>  $lines
     */
    public function createBalancedJournal(array $header, array $lines): Journal
    {
        if (count($lines) < 2) {
            throw new InvalidArgumentException('Jurnal double-entry minimal memiliki 2 baris akun.');
        }

        $journalDate = Carbon::parse($header['journal_date'])->toDateString();
        $referenceType = $header['reference_type'];

        // Period Lock (Posting Period Control ala SAP OB52): cegah posting ke bulan yang BAP-nya sudah final
        if ($referenceType !== 'bap' && $this->isPeriodLocked($journalDate)) {
            $periodMonth = Carbon::parse($journalDate)->format('Y-m');
            throw new InvalidArgumentException("Periode {$periodMonth} sudah tutup buku (BAP final) dan terkunci dari posting jurnal baru.");
        }

        $totalDebit = '0.00';
        $totalCredit = '0.00';
        $resolvedLines = [];

        foreach ($lines as $line) {
            $debit = $this->normalizeAmount($line['debit'] ?? 0);
            $credit = $this->normalizeAmount($line['credit'] ?? 0);

            $hasDebit = bccomp($debit, '0.00', 2) === 1;
            $hasCredit = bccomp($credit, '0.00', 2) === 1;

            if (bccomp($debit, '0.00', 2) === -1 || bccomp($credit, '0.00', 2) === -1) {
                throw new InvalidArgumentException('Nominal debit maupun kredit tidak boleh negatif.');
            }

            if (! $hasDebit && ! $hasCredit) {
                throw new InvalidArgumentException('Setiap baris jurnal harus memiliki nilai debit atau kredit positif.');
            }

            if ($hasDebit && $hasCredit) {
                throw new InvalidArgumentException('Setiap baris jurnal hanya boleh mengisi sisi Debit ATAU sisi Kredit, tidak boleh keduanya sekaligus.');
            }

            $coaId = $line['coa_id'] ?? null;
            if ($coaId === null) {
                $code = $line['account_code'] ?? '';
                $coaId = CoaAccount::query()->where('account_code', $code)->value('id');
                if ($coaId === null) {
                    throw new InvalidArgumentException("Akun COA [{$code}] tidak ditemukan.");
                }
            }

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);

            $resolvedLines[] = [
                'coa_id' => (int) $coaId,
                'debit' => $debit,
                'credit' => $credit,
            ];
        }

        if (bccomp($totalDebit, '0.00', 2) <= 0 || bccomp($totalDebit, $totalCredit, 2) !== 0) {
            throw new InvalidArgumentException("Jurnal tidak berimbang: Debit ({$totalDebit}) != Credit ({$totalCredit}).");
        }

        return DB::transaction(function () use ($header, $journalDate, $resolvedLines): Journal {
            $journal = Journal::create([
                'journal_code' => $header['journal_code'] ?? $this->generateJournalCode(),
                'transaction_code' => $header['transaction_code'] ?? null,
                'journal_date' => $journalDate,
                'reference_type' => $header['reference_type'],
                'reference_id' => $header['reference_id'] ?? null,
                'reversed_journal_id' => $header['reversed_journal_id'] ?? null,
                'pic_name' => $header['pic_name'] ?? null,
                'description' => $header['description'] ?? null,
                'created_by' => $header['created_by'],
                'is_balanced' => true,
            ]);

            foreach ($resolvedLines as $line) {
                JournalLine::create([
                    'journal_id' => $journal->id,
                    'coa_id' => $line['coa_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                ]);
            }

            return $journal->load('lines.coaAccount');
        });
    }

    /**
     * Koreksi jurnal via jurnal pembalik tanpa mengubah atau menghapus jurnal asli.
     */
    public function createReversalJournal(
        Journal $originalJournal,
        int $actorId,
        string $reason,
        ?string $journalDate = null,
        bool $allowSubLedgerReversal = false,
    ): Journal {
        if ($originalJournal->reversed_journal_id !== null) {
            throw new InvalidArgumentException("Jurnal {$originalJournal->journal_code} sudah merupakan jurnal pembalik dan tidak boleh dibalik ulang.");
        }

        if (Journal::query()->where('reversed_journal_id', $originalJournal->id)->exists()) {
            throw new InvalidArgumentException("Jurnal {$originalJournal->journal_code} sudah memiliki jurnal pembalik.");
        }

        // Integritas Sub-Ledger (ala SAP FI-AR): jurnal pembayaran aktif harus dibatalkan lewat Void Pembayaran
        if (
            ! $allowSubLedgerReversal
            && $originalJournal->reference_type === 'payment'
            && $originalJournal->reference_id !== null
        ) {
            $activePayment = SalePayment::query()
                ->where('id', $originalJournal->reference_id)
                ->where('status', 'paid')
                ->first();

            if ($activePayment !== null) {
                throw new InvalidArgumentException("Jurnal {$originalJournal->journal_code} tertaut ke pembayaran aktif {$activePayment->payment_code}. Gunakan aksi Void Pembayaran di modul Sales agar Sub-Ledger dan Buku Besar tetap sinkron.");
            }
        }

        $originalJournal->load('lines');
        $reversedLines = [];

        foreach ($originalJournal->lines as $line) {
            $reversedLines[] = [
                'coa_id' => $line->coa_id,
                'debit' => $this->normalizeAmount($line->credit),
                'credit' => $this->normalizeAmount($line->debit),
            ];
        }

        $reversal = $this->createBalancedJournal([
            'transaction_code' => $originalJournal->transaction_code,
            'journal_date' => $journalDate ?? now()->toDateString(),
            'reference_type' => 'adj',
            'reference_id' => $originalJournal->id,
            'reversed_journal_id' => $originalJournal->id,
            'pic_name' => null,
            'description' => "Jurnal Pembalik untuk {$originalJournal->journal_code}: {$reason}",
            'created_by' => $actorId,
        ], $reversedLines);

        $this->auditLogService->record(
            $actorId,
            'reverse_journal',
            'TB_T_JOURNALS',
            $reversal->id,
            ['reversed_journal_id' => $originalJournal->id, 'original_code' => $originalJournal->journal_code],
            ['reversal_journal_id' => $reversal->id, 'reversal_code' => $reversal->journal_code],
            $reason
        );

        return $reversal;
    }

    private function normalizeAmount(float|int|string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
