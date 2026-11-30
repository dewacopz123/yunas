<?php

namespace App\Services;

use App\Models\JournalLine;
use App\Models\ProfitSharing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProfitSharingService
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Hitung ringkasan kas bulanan dari TB_T_JOURNAL_LINES.
     * Depresiasi aset (5-105) adalah beban non-kas dan TIDAK memotong laba kas.
     *
     * @return array{total_revenue: float, total_cash_expense: float, non_cash_depreciation: float, cash_profit: float}
     */
    public function computeCashSummary(string $periodMonth): array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            throw new InvalidArgumentException('Format period_month harus YYYY-MM.');
        }

        $startDate = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->toDateString();
        $endDate = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->toDateString();

        $lines = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->join('TB_M_COA_ACCOUNTS', 'TB_T_JOURNAL_LINES.coa_id', '=', 'TB_M_COA_ACCOUNTS.id')
            ->whereBetween('TB_T_JOURNALS.journal_date', [$startDate, $endDate])
            ->where('TB_T_JOURNALS.reference_type', '!=', 'bap')
            ->select([
                'TB_M_COA_ACCOUNTS.account_code',
                'TB_M_COA_ACCOUNTS.account_type',
                'TB_T_JOURNAL_LINES.debit',
                'TB_T_JOURNAL_LINES.credit',
            ])
            ->get();

        $totalRevenue = 0.0;
        $totalCashExpense = 0.0;
        $nonCashDepreciation = 0.0;

        foreach ($lines as $line) {
            if ($line->account_type === 'pnd') {
                $totalRevenue += ((float) $line->credit - (float) $line->debit);
            } elseif (in_array($line->account_code, ['5-101', '5-102', '5-103', '5-104'], true)) {
                $totalCashExpense += ((float) $line->debit - (float) $line->credit);
            } elseif ($line->account_code === '5-105') {
                $nonCashDepreciation += ((float) $line->debit - (float) $line->credit);
            }
        }

        $totalRevenue = round($totalRevenue, 2);
        $totalCashExpense = round($totalCashExpense, 2);
        $nonCashDepreciation = round($nonCashDepreciation, 2);
        $cashProfit = round($totalRevenue - $totalCashExpense, 2);

        return [
            'total_revenue' => $totalRevenue,
            'total_cash_expense' => $totalCashExpense,
            'non_cash_depreciation' => $nonCashDepreciation,
            'cash_profit' => $cashProfit,
        ];
    }

    /**
     * Hitung dan simpan draft Bagi Hasil 80:20 pada TB_T_PROFIT_SHARING.
     */
    public function calculateAndSaveDraft(string $periodMonth): ProfitSharing
    {
        $existing = ProfitSharing::query()->where('period_month', $periodMonth)->first();
        if ($existing !== null && $existing->status === 'final') {
            throw new InvalidArgumentException("BAP periode {$periodMonth} sudah difinalisasi dan tidak boleh dihitung ulang.");
        }

        $summary = $this->computeCashSummary($periodMonth);
        $cashProfit = $summary['cash_profit'];

        if ($cashProfit <= 0) {
            $ownerShare = 0.0;
            $managerShare = 0.0;
            $status = 'rugi_tanpa_bagi_hasil';
        } else {
            $ownerShare = round($cashProfit * 0.80, 0);
            $managerShare = round($cashProfit - $ownerShare, 2);
            $status = 'draft';
        }

        return ProfitSharing::updateOrCreate(
            ['period_month' => $periodMonth],
            [
                'total_revenue' => $summary['total_revenue'],
                'total_cash_expense' => $summary['total_cash_expense'],
                'cash_profit' => $cashProfit,
                'owner_share_80' => $ownerShare,
                'manager_share_20' => $managerShare,
                'status' => $status,
            ]
        );
    }

    /**
     * Finalisasi BAP Bagi Hasil oleh Pemilik dan catat jurnal 3-201 D + 3-202 D / 1-102 K.
     */
    public function finalizeBap(
        ProfitSharing $profitSharing,
        int $ownerId,
        ?string $bapDate = null,
        ?string $bapFile = null,
    ): ProfitSharing {
        if ($profitSharing->status === 'final') {
            throw new InvalidArgumentException("BAP periode {$profitSharing->period_month} sudah berstatus final.");
        }

        if ((float) $profitSharing->cash_profit <= 0) {
            throw new InvalidArgumentException('Laba kas <= 0; periode ini berstatus rugi tanpa bagi hasil.');
        }

        return DB::transaction(function () use ($profitSharing, $ownerId, $bapDate, $bapFile): ProfitSharing {
            $date = $bapDate ?? now()->toDateString();
            $ownerShare = round((float) $profitSharing->owner_share_80, 2);
            $managerShare = round((float) $profitSharing->manager_share_20, 2);
            $totalShare = round($ownerShare + $managerShare, 2);

            $journal = $this->journalService->createBalancedJournal([
                'transaction_code' => "BAP-{$profitSharing->period_month}",
                'journal_date' => $date,
                'reference_type' => 'bap',
                'reference_id' => $profitSharing->id,
                'description' => "Finalisasi Bagi Hasil 80:20 periode {$profitSharing->period_month}",
                'created_by' => $ownerId,
            ], [
                ['account_code' => '3-201', 'debit' => $ownerShare, 'credit' => 0],
                ['account_code' => '3-202', 'debit' => $managerShare, 'credit' => 0],
                ['account_code' => '1-102', 'debit' => 0, 'credit' => $totalShare],
            ]);

            $oldStatus = $profitSharing->status;

            $profitSharing->update([
                'status' => 'final',
                'approved_by' => $ownerId,
                'bap_date' => $date,
                'bap_file' => $bapFile ?? "bap-{$profitSharing->period_month}.pdf",
                'journal_id' => $journal->id,
            ]);

            $this->auditLogService->record(
                $ownerId,
                'finalize_bap',
                'TB_T_PROFIT_SHARING',
                $profitSharing->id,
                ['status' => $oldStatus],
                ['status' => 'final', 'journal_id' => $journal->id, 'cash_profit' => $totalShare]
            );

            return $profitSharing->fresh(['journal.lines.coaAccount', 'approver']);
        });
    }

    /**
     * Hasilkan konten CSV kompatibel Excel untuk laporan Bagi Hasil 20:80.
     */
    public function exportExcelCsv(string $periodMonth): string
    {
        $summary = $this->computeCashSummary($periodMonth);
        $record = ProfitSharing::query()->where('period_month', $periodMonth)->first();

        $rows = [
            ['Laporan Bagi Hasil 20:80 Yunas Studio', $periodMonth],
            ['Total Pendapatan (4-xxx)', number_format($summary['total_revenue'], 2, '.', '')],
            ['Total Beban Kas (5-101 s.d. 5-104)', number_format($summary['total_cash_expense'], 2, '.', '')],
            ['Beban Depresiasi Non-Kas (5-105 - Tidak Memotong Laba Kas)', number_format($summary['non_cash_depreciation'], 2, '.', '')],
            ['Laba Kas', number_format($summary['cash_profit'], 2, '.', '')],
            ['Porsi Pemilik (80%)', number_format((float) ($record->owner_share_80 ?? 0), 2, '.', '')],
            ['Porsi Manajer (20%)', number_format((float) ($record->manager_share_20 ?? 0), 2, '.', '')],
            ['Status BAP', $record->status ?? 'draft'],
        ];

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return (string) $csv;
    }
}
