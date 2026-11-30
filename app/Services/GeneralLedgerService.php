<?php

namespace App\Services;

use App\Models\CoaAccount;
use App\Models\JournalLine;
use Carbon\Carbon;
use InvalidArgumentException;

class GeneralLedgerService
{
    /**
     * Normalisasi rentang tanggal dari period_month (YYYY-MM) atau start_date/end_date.
     *
     * @return array{period_month: string, start_date: string, end_date: string}
     */
    public function resolveDateRange(?string $periodMonth, ?string $startDate, ?string $endDate): array
    {
        if ($startDate !== null && $startDate !== '' && $endDate !== null && $endDate !== '') {
            $start = Carbon::parse($startDate)->toDateString();
            $end = Carbon::parse($endDate)->toDateString();
            if ($start > $end) {
                throw new InvalidArgumentException('Tanggal mulai tidak boleh lebih besar dari tanggal akhir.');
            }

            return [
                'period_month' => $periodMonth ?: Carbon::parse($start)->format('Y-m'),
                'start_date' => $start,
                'end_date' => $end,
            ];
        }

        $month = ($periodMonth !== null && preg_match('/^\d{4}-\d{2}$/', $periodMonth))
            ? $periodMonth
            : now()->format('Y-m');

        $base = Carbon::createFromFormat('Y-m', $month);

        return [
            'period_month' => $month,
            'start_date' => $base->copy()->startOfMonth()->toDateString(),
            'end_date' => $base->copy()->endOfMonth()->toDateString(),
        ];
    }

    /**
     * Tentukan apakah akun termasuk Akun Nominal (reset tiap awal tahun buku) atau Akun Riil (kumulatif).
     */
    public function isNominalAccount(CoaAccount $account): bool
    {
        return in_array($account->account_type, ['pnd', 'bbn'], true)
            || in_array($account->account_code, ['3-201', '3-202'], true);
    }

    /**
     * Ringkasan Buku Besar (Neraca Saldo) untuk seluruh 17 akun COA pada rentang tanggal.
     * - Akun Riil (1-xxx, 2-xxx, 3-101): Saldo Awal kumulatif sejak awal pencatatan (< startDate).
     * - Akun Nominal (4-xxx, 5-xxx, 3-201, 3-202): Saldo Awal dihitung Year-to-Date sejak awal tahun buku (YYYY-01-01 s.d. < startDate).
     * - Perhitungan memakai bcmath skala 2 desimal untuk presisi akuntansi eksak.
     *
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   prior_retained_earnings: float,
     *   totals: array{period_debit: float, period_credit: float, closing_debit: float, closing_credit: float, is_balanced: bool}
     * }
     */
    public function buildSummary(
        string $startDate,
        string $endDate,
        ?string $accountType = null,
        bool $onlyActive = false,
    ): array {
        $fiscalYearStart = Carbon::parse($startDate)->startOfYear()->toDateString();

        $accounts = CoaAccount::query()
            ->when($accountType !== null && $accountType !== '', fn ($q) => $q->where('account_type', $accountType))
            ->orderBy('account_code')
            ->get();

        // Akumulasi seluruh periode sebelum startDate (untuk akun Riil)
        $allTimeOpening = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNALS.journal_date', '<', $startDate)
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        // Akumulasi YTD [fiscalYearStart .. < startDate] (untuk akun Nominal)
        $ytdOpening = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNALS.journal_date', '>=', $fiscalYearStart)
            ->where('TB_T_JOURNALS.journal_date', '<', $startDate)
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        // Mutasi periode berjalan [startDate..endDate]
        $periodSums = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->whereBetween('TB_T_JOURNALS.journal_date', [$startDate, $endDate])
            ->selectRaw('TB_T_JOURNAL_LINES.coa_id, SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit, COUNT(TB_T_JOURNAL_LINES.id) as entry_count')
            ->groupBy('TB_T_JOURNAL_LINES.coa_id')
            ->get()
            ->keyBy('coa_id');

        // Laba Ditahan Tahun Sebelumnya (akumulasi akun nominal < fiscalYearStart)
        $priorRetainedStr = $this->computePriorYearsRetainedEarnings($fiscalYearStart);

        $rows = [];
        $sumPeriodDebit = '0.00';
        $sumPeriodCredit = '0.00';
        $sumClosingDebit = '0.00';
        $sumClosingCredit = '0.00';

        foreach ($accounts as $account) {
            $isNominal = $this->isNominalAccount($account);
            $openRow = $isNominal ? $ytdOpening->get($account->id) : $allTimeOpening->get($account->id);

            $openDebit = $this->fmt($openRow->total_debit ?? 0);
            $openCredit = $this->fmt($openRow->total_credit ?? 0);

            $openingBalance = $account->normal_balance === 'D'
                ? bcsub($openDebit, $openCredit, 2)
                : bcsub($openCredit, $openDebit, 2);

            $periodRow = $periodSums->get($account->id);
            $periodDebit = $this->fmt($periodRow->total_debit ?? 0);
            $periodCredit = $this->fmt($periodRow->total_credit ?? 0);
            $entryCount = (int) ($periodRow->entry_count ?? 0);

            $periodDelta = $account->normal_balance === 'D'
                ? bcsub($periodDebit, $periodCredit, 2)
                : bcsub($periodCredit, $periodDebit, 2);

            $closingBalance = bcadd($openingBalance, $periodDelta, 2);

            if ($account->normal_balance === 'D') {
                $closingDebit = bccomp($closingBalance, '0.00', 2) >= 0 ? $closingBalance : '0.00';
                $closingCredit = bccomp($closingBalance, '0.00', 2) < 0 ? ltrim($closingBalance, '-') : '0.00';
            } else {
                $closingCredit = bccomp($closingBalance, '0.00', 2) >= 0 ? $closingBalance : '0.00';
                $closingDebit = bccomp($closingBalance, '0.00', 2) < 0 ? ltrim($closingBalance, '-') : '0.00';
            }

            $sumPeriodDebit = bcadd($sumPeriodDebit, $periodDebit, 2);
            $sumPeriodCredit = bcadd($sumPeriodCredit, $periodCredit, 2);
            $sumClosingDebit = bcadd($sumClosingDebit, $closingDebit, 2);
            $sumClosingCredit = bcadd($sumClosingCredit, $closingCredit, 2);

            $hasActivity = $entryCount > 0
                || bccomp($openingBalance, '0.00', 2) !== 0
                || bccomp($closingBalance, '0.00', 2) !== 0;

            if ($onlyActive && ! $hasActivity) {
                continue;
            }

            $rows[] = [
                'account' => $account,
                'is_nominal' => $isNominal,
                'opening_balance' => (float) $openingBalance,
                'period_debit' => (float) $periodDebit,
                'period_credit' => (float) $periodCredit,
                'closing_balance' => (float) $closingBalance,
                'closing_debit' => (float) $closingDebit,
                'closing_credit' => (float) $closingCredit,
                'closing_side' => bccomp($closingDebit, '0.00', 2) === 1 ? 'D' : (bccomp($closingCredit, '0.00', 2) === 1 ? 'K' : $account->normal_balance),
                'entry_count' => $entryCount,
            ];
        }

        // Untuk verifikasi neraca saldo lintas tahun buku (jika ada transaksi tahun sebelumnya), masukkan saldo laba ditahan tahun sebelumnya ke sisi D/K
        $trialDebitWithRetained = $sumClosingDebit;
        $trialCreditWithRetained = $sumClosingCredit;
        if ($accountType === null) {
            if (bccomp($priorRetainedStr, '0.00', 2) > 0) {
                $trialCreditWithRetained = bcadd($trialCreditWithRetained, $priorRetainedStr, 2);
            } elseif (bccomp($priorRetainedStr, '0.00', 2) < 0) {
                $trialDebitWithRetained = bcadd($trialDebitWithRetained, ltrim($priorRetainedStr, '-'), 2);
            }
        }

        return [
            'rows' => $rows,
            'prior_retained_earnings' => (float) $priorRetainedStr,
            'totals' => [
                'period_debit' => (float) $sumPeriodDebit,
                'period_credit' => (float) $sumPeriodCredit,
                'closing_debit' => (float) $trialDebitWithRetained,
                'closing_credit' => (float) $trialCreditWithRetained,
                'is_balanced' => bccomp($trialDebitWithRetained, $trialCreditWithRetained, 2) === 0
                    && bccomp($sumPeriodDebit, $sumPeriodCredit, 2) === 0,
            ],
        ];
    }

    /**
     * Detail Buku Besar (mutasi kronologis + saldo berjalan) untuk 1 akun COA tertentu.
     *
     * @return array{
     *   account: CoaAccount,
     *   is_nominal: bool,
     *   opening_balance: float,
     *   opening_side: string,
     *   entries: list<array<string, mixed>>,
     *   period_debit: float,
     *   period_credit: float,
     *   closing_balance: float,
     *   closing_side: string
     * }
     */
    public function buildAccountLedger(CoaAccount $account, string $startDate, string $endDate): array
    {
        $isNominal = $this->isNominalAccount($account);
        $fiscalYearStart = Carbon::parse($startDate)->startOfYear()->toDateString();

        $openingQuery = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNAL_LINES.coa_id', $account->id)
            ->where('TB_T_JOURNALS.journal_date', '<', $startDate);

        if ($isNominal) {
            $openingQuery->where('TB_T_JOURNALS.journal_date', '>=', $fiscalYearStart);
        }

        $openingAgg = $openingQuery
            ->selectRaw('SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->first();

        $openDebit = $this->fmt($openingAgg->total_debit ?? 0);
        $openCredit = $this->fmt($openingAgg->total_credit ?? 0);

        $openingBalance = $account->normal_balance === 'D'
            ? bcsub($openDebit, $openCredit, 2)
            : bcsub($openCredit, $openDebit, 2);

        $rawEntries = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNAL_LINES.coa_id', $account->id)
            ->whereBetween('TB_T_JOURNALS.journal_date', [$startDate, $endDate])
            ->orderBy('TB_T_JOURNALS.journal_date')
            ->orderBy('TB_T_JOURNALS.id')
            ->orderBy('TB_T_JOURNAL_LINES.id')
            ->select([
                'TB_T_JOURNAL_LINES.id as line_id',
                'TB_T_JOURNAL_LINES.debit',
                'TB_T_JOURNAL_LINES.credit',
                'TB_T_JOURNALS.id as journal_id',
                'TB_T_JOURNALS.journal_code',
                'TB_T_JOURNALS.transaction_code',
                'TB_T_JOURNALS.journal_date',
                'TB_T_JOURNALS.reference_type',
                'TB_T_JOURNALS.reference_id',
                'TB_T_JOURNALS.reversed_journal_id',
                'TB_T_JOURNALS.pic_name',
                'TB_T_JOURNALS.description',
            ])
            ->get();

        $running = $openingBalance;
        $periodDebit = '0.00';
        $periodCredit = '0.00';
        $entries = [];

        foreach ($rawEntries as $row) {
            $debit = $this->fmt($row->debit);
            $credit = $this->fmt($row->credit);
            $periodDebit = bcadd($periodDebit, $debit, 2);
            $periodCredit = bcadd($periodCredit, $credit, 2);

            $delta = $account->normal_balance === 'D'
                ? bcsub($debit, $credit, 2)
                : bcsub($credit, $debit, 2);
            $running = bcadd($running, $delta, 2);

            $entries[] = [
                'line_id' => $row->line_id,
                'journal_id' => $row->journal_id,
                'journal_code' => $row->journal_code,
                'transaction_code' => $row->transaction_code,
                'journal_date' => $row->journal_date,
                'reference_type' => $row->reference_type,
                'reference_id' => $row->reference_id,
                'reversed_journal_id' => $row->reversed_journal_id,
                'pic_name' => $row->pic_name,
                'description' => $row->description,
                'debit' => (float) $debit,
                'credit' => (float) $credit,
                'running_balance' => (float) $running,
                'balance_side' => $this->resolveBalanceSide($account->normal_balance, $running),
            ];
        }

        return [
            'account' => $account,
            'is_nominal' => $isNominal,
            'opening_balance' => (float) $openingBalance,
            'opening_side' => $this->resolveBalanceSide($account->normal_balance, $openingBalance),
            'entries' => $entries,
            'period_debit' => (float) $periodDebit,
            'period_credit' => (float) $periodCredit,
            'closing_balance' => (float) $running,
            'closing_side' => $this->resolveBalanceSide($account->normal_balance, $running),
        ];
    }

    /**
     * Hitung Laba Ditahan akumulasi tahun-tahun buku sebelumnya (< fiscalYearStart)
     * dari seluruh akun Nominal (4-xxx, 5-xxx, 3-201, 3-202).
     */
    public function computePriorYearsRetainedEarnings(string $fiscalYearStart): string
    {
        $rows = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->join('TB_M_COA_ACCOUNTS', 'TB_T_JOURNAL_LINES.coa_id', '=', 'TB_M_COA_ACCOUNTS.id')
            ->where('TB_T_JOURNALS.journal_date', '<', $fiscalYearStart)
            ->where(function ($q): void {
                $q->whereIn('TB_M_COA_ACCOUNTS.account_type', ['pnd', 'bbn'])
                    ->orWhereIn('TB_M_COA_ACCOUNTS.account_code', ['3-201', '3-202']);
            })
            ->selectRaw('SUM(TB_T_JOURNAL_LINES.credit) as total_credit, SUM(TB_T_JOURNAL_LINES.debit) as total_debit')
            ->first();

        $credit = $this->fmt($rows->total_credit ?? 0);
        $debit = $this->fmt($rows->total_debit ?? 0);

        return bcsub($credit, $debit, 2);
    }

    /**
     * Export CSV UTF-8 kompatibel Excel untuk Buku Besar (per akun atau ringkasan 17 akun).
     */
    public function exportCsv(string $startDate, string $endDate, ?CoaAccount $account = null, ?string $accountType = null): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        if ($account !== null) {
            $ledger = $this->buildAccountLedger($account, $startDate, $endDate);
            fputcsv($handle, ["Buku Besar Akun {$account->account_code} - {$account->account_name}", "{$startDate} s.d. {$endDate}"]);
            fputcsv($handle, ['Saldo Normal', $account->normal_balance, 'Sifat Akun', $ledger['is_nominal'] ? 'Nominal (YTD)' : 'Riil (Kumulatif)']);
            fputcsv($handle, ['Tanggal', 'Kode Jurnal', 'Kode Transaksi', 'Referensi', 'Keterangan', 'Debit', 'Kredit', 'Saldo Berjalan', 'Posisi']);
            fputcsv($handle, [$startDate, '-', '-', 'opening', 'Saldo Awal', '0.00', '0.00', number_format($ledger['opening_balance'], 2, '.', ''), $ledger['opening_side']]);

            foreach ($ledger['entries'] as $entry) {
                fputcsv($handle, [
                    $entry['journal_date'],
                    $entry['journal_code'],
                    $entry['transaction_code'] ?? '-',
                    $entry['reference_type'],
                    $entry['description'] ?? '-',
                    number_format($entry['debit'], 2, '.', ''),
                    number_format($entry['credit'], 2, '.', ''),
                    number_format($entry['running_balance'], 2, '.', ''),
                    $entry['balance_side'],
                ]);
            }

            fputcsv($handle, [
                $endDate,
                'TOTAL',
                '-',
                'closing',
                'Total Mutasi & Saldo Akhir',
                number_format($ledger['period_debit'], 2, '.', ''),
                number_format($ledger['period_credit'], 2, '.', ''),
                number_format($ledger['closing_balance'], 2, '.', ''),
                $ledger['closing_side'],
            ]);
        } else {
            $summary = $this->buildSummary($startDate, $endDate, $accountType);
            fputcsv($handle, ['Ringkasan Buku Besar (Neraca Saldo) Yunas Studio', "{$startDate} s.d. {$endDate}"]);
            fputcsv($handle, ['Kode COA', 'Nama Akun', 'Kelompok', 'Saldo Normal', 'Saldo Awal', 'Mutasi Debit', 'Mutasi Kredit', 'Saldo Akhir (D)', 'Saldo Akhir (K)']);

            foreach ($summary['rows'] as $row) {
                fputcsv($handle, [
                    $row['account']->account_code,
                    $row['account']->account_name,
                    $row['account']->account_type,
                    $row['account']->normal_balance,
                    number_format($row['opening_balance'], 2, '.', ''),
                    number_format($row['period_debit'], 2, '.', ''),
                    number_format($row['period_credit'], 2, '.', ''),
                    number_format($row['closing_debit'], 2, '.', ''),
                    number_format($row['closing_credit'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, [
                'TOTAL',
                'Keseimbangan Trial Balance',
                '-',
                $summary['totals']['is_balanced'] ? 'BALANCED' : 'UNBALANCED',
                '-',
                number_format($summary['totals']['period_debit'], 2, '.', ''),
                number_format($summary['totals']['period_credit'], 2, '.', ''),
                number_format($summary['totals']['closing_debit'], 2, '.', ''),
                number_format($summary['totals']['closing_credit'], 2, '.', ''),
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function fmt(float|int|string|null $val): string
    {
        return number_format((float) ($val ?? 0), 2, '.', '');
    }

    private function resolveBalanceSide(string $normalBalance, string $signedBalance): string
    {
        if (bccomp($signedBalance, '0.00', 2) >= 0) {
            return $normalBalance;
        }

        return $normalBalance === 'D' ? 'K' : 'D';
    }
}
