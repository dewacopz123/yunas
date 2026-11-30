<?php

namespace App\Services;

use App\Models\CoaAccount;
use App\Models\JournalLine;
use Carbon\Carbon;

class FinancialReportService
{
    public function __construct(
        private readonly GeneralLedgerService $ledgerService,
    ) {}

    /**
     * Laporan Laba Rugi (Income Statement) periode [startDate..endDate]:
     * Memisahkan Laba Kas (tanpa depresiasi 5-105) dan Laba Bersih Akuntansi (setelah depresiasi 5-105).
     *
     * @return array<string, mixed>
     */
    public function buildIncomeStatement(string $startDate, string $endDate): array
    {
        $accounts = CoaAccount::query()
            ->whereIn('account_type', ['pnd', 'bbn'])
            ->orderBy('account_code')
            ->get();

        $sums = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->whereBetween('TB_T_JOURNALS.journal_date', [$startDate, $endDate])
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        $revenues = [];
        $cashExpenses = [];
        $nonCashExpenses = [];

        $totalRevenue = '0.00';
        $totalCashExpense = '0.00';
        $totalNonCashExpense = '0.00';

        foreach ($accounts as $acc) {
            $row = $sums->get($acc->id);
            $debit = $this->fmt($row->total_debit ?? 0);
            $credit = $this->fmt($row->total_credit ?? 0);

            if ($acc->account_type === 'pnd') {
                $amount = bcsub($credit, $debit, 2);
                $totalRevenue = bcadd($totalRevenue, $amount, 2);
                $revenues[] = ['account' => $acc, 'amount' => (float) $amount];
            } elseif ($acc->account_code === '5-105') {
                $amount = bcsub($debit, $credit, 2);
                $totalNonCashExpense = bcadd($totalNonCashExpense, $amount, 2);
                $nonCashExpenses[] = ['account' => $acc, 'amount' => (float) $amount];
            } else {
                $amount = bcsub($debit, $credit, 2);
                $totalCashExpense = bcadd($totalCashExpense, $amount, 2);
                $cashExpenses[] = ['account' => $acc, 'amount' => (float) $amount];
            }
        }

        $cashProfit = bcsub($totalRevenue, $totalCashExpense, 2);
        $totalAllExpense = bcadd($totalCashExpense, $totalNonCashExpense, 2);
        $netAccountingProfit = bcsub($totalRevenue, $totalAllExpense, 2);

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenues' => $revenues,
            'cash_expenses' => $cashExpenses,
            'non_cash_expenses' => $nonCashExpenses,
            'total_revenue' => (float) $totalRevenue,
            'total_cash_expense' => (float) $totalCashExpense,
            'total_non_cash_expense' => (float) $totalNonCashExpense,
            'cash_profit' => (float) $cashProfit,
            'net_accounting_profit' => (float) $netAccountingProfit,
        ];
    }

    /**
     * Neraca / Laporan Posisi Keuangan (Balance Sheet) per tanggal asOfDate:
     * Membuktikan persamaan akuntansi: Total Aset = Total Kewajiban + Total Ekuitas.
     *
     * @return array<string, mixed>
     */
    public function buildBalanceSheet(string $asOfDate): array
    {
        $fiscalYearStart = Carbon::parse($asOfDate)->startOfYear()->toDateString();

        $accounts = CoaAccount::query()
            ->whereIn('account_type', ['aset', 'kwj', 'eku'])
            ->orderBy('account_code')
            ->get();

        // Saldo kumulatif s.d. asOfDate
        $cumSums = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNALS.journal_date', '<=', $asOfDate)
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        // Distribusi bagi hasil tahun berjalan (YTD) untuk 3-201 & 3-202
        $ytdSums = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->whereBetween('TB_T_JOURNALS.journal_date', [$fiscalYearStart, $asOfDate])
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        $assets = [];
        $liabilities = [];
        $equities = [];

        $totalAssets = '0.00';
        $totalLiabilities = '0.00';
        $totalEquityAccounts = '0.00';

        foreach ($accounts as $acc) {
            $isYtdDist = in_array($acc->account_code, ['3-201', '3-202'], true);
            $row = $isYtdDist ? $ytdSums->get($acc->id) : $cumSums->get($acc->id);
            $debit = $this->fmt($row->total_debit ?? 0);
            $credit = $this->fmt($row->total_credit ?? 0);

            if ($acc->account_type === 'aset') {
                // Kontra-aset 1-202 mengurangi total aset (debit - credit bernilai negatif)
                $signedAssetValue = bcsub($debit, $credit, 2);
                $totalAssets = bcadd($totalAssets, $signedAssetValue, 2);
                $assets[] = [
                    'account' => $acc,
                    'amount' => (float) $signedAssetValue,
                    'is_contra' => $acc->normal_balance === 'K',
                ];
            } elseif ($acc->account_type === 'kwj') {
                $amount = bcsub($credit, $debit, 2);
                $totalLiabilities = bcadd($totalLiabilities, $amount, 2);
                $liabilities[] = ['account' => $acc, 'amount' => (float) $amount];
            } else {
                // Modal 3-101 (K -> positif), Distribusi 3-201/3-202 (D -> negatif mengurangi ekuitas)
                $signedEquity = bcsub($credit, $debit, 2);
                $totalEquityAccounts = bcadd($totalEquityAccounts, $signedEquity, 2);
                $equities[] = [
                    'account' => $acc,
                    'amount' => (float) $signedEquity,
                    'is_distribution' => $isYtdDist,
                ];
            }
        }

        // Laba Ditahan Tahun Sebelumnya (< fiscalYearStart) + Laba Bersih Tahun Berjalan (YTD)
        $priorRetained = $this->ledgerService->computePriorYearsRetainedEarnings($fiscalYearStart);
        $ytdIncome = $this->buildIncomeStatement($fiscalYearStart, $asOfDate);
        $currentYearEarnings = $this->fmt($ytdIncome['net_accounting_profit']);

        $totalEquity = bcadd(bcadd($totalEquityAccounts, $priorRetained, 2), $currentYearEarnings, 2);
        $totalLiabilitiesAndEquity = bcadd($totalLiabilities, $totalEquity, 2);

        return [
            'as_of_date' => $asOfDate,
            'fiscal_year_start' => $fiscalYearStart,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equities' => $equities,
            'prior_retained_earnings' => (float) $priorRetained,
            'current_year_earnings' => (float) $currentYearEarnings,
            'total_assets' => (float) $totalAssets,
            'total_liabilities' => (float) $totalLiabilities,
            'total_equity' => (float) $totalEquity,
            'total_liabilities_and_equity' => (float) $totalLiabilitiesAndEquity,
            'is_balanced' => bccomp($totalAssets, $totalLiabilitiesAndEquity, 2) === 0,
        ];
    }

    private function fmt(float|int|string|null $val): string
    {
        return number_format((float) ($val ?? 0), 2, '.', '');
    }
}
