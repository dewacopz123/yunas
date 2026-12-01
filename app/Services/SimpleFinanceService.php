<?php

namespace App\Services;

use App\Models\CoaAccount;
use App\Models\Journal;
use App\Models\JournalLine;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SimpleFinanceService
{
    public const FRIENDLY_ACCOUNT_LABELS = [
        '1-101' => 'Uang Tunai di Studio',
        '1-102' => 'Uang di Rekening Bank / QRIS',
        '1-201' => 'Nilai Beli Peralatan Studio',
        '1-202' => 'Akumulasi Penyusutan Peralatan',
        '2-101' => 'Titipan DP Pelanggan (Belum Lunas)',
        '2-102' => 'Bonus / Bagi Hasil Belum Cair',
        '3-101' => 'Modal dari Pemilik',
        '3-201' => 'Bagi Hasil Pemilik (80%)',
        '3-202' => 'Bagi Hasil Manajer (20%)',
        '4-101' => 'Pemasukan Paket Foto',
        '4-102' => 'Pemasukan Jasa Tambahan / Add-on',
        '4-103' => 'Pemasukan DP Hangus (Batal)',
        '5-101' => 'Belanja Operasional Studio',
        '5-102' => 'Upah Tenaga Lepas (Freelance)',
        '5-103' => 'Gaji Pokok Pegawai',
        '5-104' => 'Bonus Pegawai (Omzet & Kinerja)',
        '5-105' => 'Estimasi Penyusutan Alat (Non-Tunai)',
    ];

    public const FRIENDLY_SOURCE_LABELS = [
        'payment' => 'Pembayaran Pelanggan',
        'sale' => 'Pesanan Foto',
        'exp' => 'Pengeluaran Studio',
        'asset' => 'Pembelian Peralatan',
        'depr' => 'Penyusutan Peralatan',
        'pay' => 'Gaji & Bonus',
        'bap' => 'Pencairan Bagi Hasil',
        'adj' => 'Koreksi / Pembatalan',
    ];

    public function __construct(
        private readonly GeneralLedgerService $ledgerService,
    ) {}

    public function friendlyAccountName(string $code, ?string $fallback = null): string
    {
        return self::FRIENDLY_ACCOUNT_LABELS[$code] ?? ($fallback ?? $code);
    }

    public function friendlySourceName(string $referenceType): string
    {
        return self::FRIENDLY_SOURCE_LABELS[$referenceType] ?? $referenceType;
    }

    /**
     * Ringkasan saldo dompet nyata studio (Tunai & Bank/QRIS) serta aliran kas pada rentang tanggal.
     *
     * @return array<string, float>
     */
    public function getWalletOverview(string $startDate, string $endDate): array
    {
        $cashAccount = CoaAccount::query()->where('account_code', '1-101')->first();
        $bankAccount = CoaAccount::query()->where('account_code', '1-102')->first();
        $dpAccount = CoaAccount::query()->where('account_code', '2-101')->first();

        $cashBalance = $cashAccount ? $this->computeCumulativeBalance($cashAccount, $endDate) : 0.0;
        $bankBalance = $bankAccount ? $this->computeCumulativeBalance($bankAccount, $endDate) : 0.0;
        $dpHeld = $dpAccount ? $this->computeCumulativeBalance($dpAccount, $endDate) : 0.0;

        $walletIds = array_values(array_filter([$cashAccount?->id, $bankAccount?->id]));

        $periodFlow = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->whereIn('TB_T_JOURNAL_LINES.coa_id', $walletIds)
            ->whereBetween('TB_T_JOURNALS.journal_date', [$startDate, $endDate])
            ->selectRaw('SUM(TB_T_JOURNAL_LINES.debit) as total_in, SUM(TB_T_JOURNAL_LINES.credit) as total_out')
            ->first();

        $moneyIn = (float) $this->fmt($periodFlow->total_in ?? 0);
        $moneyOut = (float) $this->fmt($periodFlow->total_out ?? 0);

        return [
            'cash_balance' => $cashBalance,
            'bank_balance' => $bankBalance,
            'total_money' => (float) bcadd($this->fmt($cashBalance), $this->fmt($bankBalance), 2),
            'dp_held' => $dpHeld,
            'period_money_in' => $moneyIn,
            'period_money_out' => $moneyOut,
            'period_net_cash' => (float) bcsub($this->fmt($moneyIn), $this->fmt($moneyOut), 2),
        ];
    }

    /**
     * Ubah entri jurnal menjadi baris Catatan Kas harian yang mudah dipahami orang awam
     * (Uang Masuk, Uang Keluar, Dompet, Kategori — tanpa istilah Debit/Kredit/COA).
     *
     * @return array<string, mixed>
     */
    public function formatCashbookRow(Journal $journal): array
    {
        $cashIn = '0.00';
        $cashOut = '0.00';
        $hasCash = false;
        $hasBank = false;
        $nonCashAmount = '0.00';
        $categories = [];

        foreach ($journal->lines as $line) {
            $code = $line->coaAccount?->account_code ?? '';
            $debit = $this->fmt($line->debit);
            $credit = $this->fmt($line->credit);

            if ($code === '1-101' || $code === '1-102') {
                if ($code === '1-101') {
                    $hasCash = true;
                } else {
                    $hasBank = true;
                }
                $cashIn = bcadd($cashIn, $debit, 2);
                $cashOut = bcadd($cashOut, $credit, 2);
            } else {
                $categories[] = $this->friendlyAccountName($code, $line->coaAccount?->account_name);
                if (bccomp($debit, '0.00', 2) === 1) {
                    $nonCashAmount = bcadd($nonCashAmount, $debit, 2);
                }
            }
        }

        $walletLabel = match (true) {
            $hasCash && $hasBank => 'Tunai & Bank',
            $hasCash => 'Tunai Studio',
            $hasBank => 'Bank / QRIS',
            default => 'Catatan Non-Tunai',
        };

        $isNonCash = ! $hasCash && ! $hasBank;

        return [
            'journal' => $journal,
            'code' => $journal->journal_code,
            'transaction_code' => $journal->transaction_code,
            'date' => $journal->journal_date,
            'source_label' => $this->friendlySourceName($journal->reference_type),
            'category_summary' => implode(', ', array_unique($categories)) ?: 'Mutasi Kas',
            'wallet_label' => $walletLabel,
            'is_non_cash' => $isNonCash,
            'money_in' => (float) $cashIn,
            'money_out' => (float) $cashOut,
            'non_cash_amount' => $isNonCash ? (float) $nonCashAmount : 0.0,
            'description' => $journal->description,
            'pic_name' => $journal->pic_name,
            'is_reversal' => $journal->reversed_journal_id !== null,
        ];
    }

    /**
     * Ambil daftar Catatan Kas otomatis (paginasi) dengan filter ramah awam.
     */
    public function paginateCashbook(?string $q, ?string $source, ?string $wallet, string $startDate, string $endDate): LengthAwarePaginator
    {
        $walletCoaId = match ($wallet) {
            'tunai' => CoaAccount::query()->where('account_code', '1-101')->value('id'),
            'bank' => CoaAccount::query()->where('account_code', '1-102')->value('id'),
            default => null,
        };

        $paginator = Journal::with(['lines.coaAccount', 'reversedJournal'])
            ->whereBetween('journal_date', [$startDate, $endDate])
            ->when($q !== null && $q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('journal_code', 'like', "%{$q}%")
                        ->orWhere('transaction_code', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhere('pic_name', 'like', "%{$q}%");
                });
            })
            ->when($source !== null && $source !== '', fn ($query) => $query->where('reference_type', $source))
            ->when($walletCoaId !== null, fn ($query) => $query->whereHas('lines', fn ($lq) => $lq->where('coa_id', $walletCoaId)))
            ->orderByDesc('journal_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $paginator->through(fn (Journal $journal): array => $this->formatCashbookRow($journal));

        return $paginator;
    }

    /**
     * Ringkasan per Pos Keuangan / Dompet untuk orang awam (pengganti Buku Besar / Neraca Saldo).
     *
     * @return array<string, mixed>
     */
    public function buildFriendlyCategorySummary(string $startDate, string $endDate): array
    {
        $summary = $this->ledgerService->buildSummary($startDate, $endDate);

        $wallets = [];
        $incomeCategories = [];
        $expenseCategories = [];
        $otherCategories = [];

        foreach ($summary['rows'] as $row) {
            /** @var CoaAccount $acc */
            $acc = $row['account'];
            $code = $acc->account_code;
            $label = $this->friendlyAccountName($code, $acc->account_name);

            // Ubah mutasi D/K menjadi bahasa Masuk (+) & Keluar (-) sesuai sifat posnya
            $isDebitNormal = $acc->normal_balance === 'D';
            $added = $isDebitNormal ? $row['period_debit'] : $row['period_credit'];
            $reduced = $isDebitNormal ? $row['period_credit'] : $row['period_debit'];

            $item = [
                'id' => $acc->id,
                'code' => $code,
                'label' => $label,
                'usage_note' => $acc->usage_note,
                'opening' => $row['opening_balance'],
                'added' => $added,
                'reduced' => $reduced,
                'net_period' => (float) bcsub($this->fmt($added), $this->fmt($reduced), 2),
                'closing' => $row['closing_balance'],
                'entry_count' => $row['entry_count'],
                'is_non_cash' => $code === '5-105',
            ];

            if (in_array($code, ['1-101', '1-102', '2-101'], true)) {
                $wallets[] = $item;
            } elseif ($acc->account_type === 'pnd') {
                $incomeCategories[] = $item;
            } elseif (in_array($code, ['5-101', '5-102', '5-103', '5-104', '3-201', '3-202'], true)) {
                $expenseCategories[] = $item;
            } else {
                $otherCategories[] = $item;
            }
        }

        return [
            'wallets' => $wallets,
            'income_categories' => $incomeCategories,
            'expense_categories' => $expenseCategories,
            'other_categories' => $otherCategories,
            'wallet_overview' => $this->getWalletOverview($startDate, $endDate),
        ];
    }

    /**
     * Riwayat mutasi 1 pos/dompet dalam bahasa awam (Masuk +, Keluar -, Saldo Berjalan).
     *
     * @return array<string, mixed>
     */
    public function buildFriendlyCategoryHistory(CoaAccount $account, string $startDate, string $endDate): array
    {
        $raw = $this->ledgerService->buildAccountLedger($account, $startDate, $endDate);
        $isDebitNormal = $account->normal_balance === 'D';

        $entries = array_map(function (array $entry) use ($isDebitNormal): array {
            $added = $isDebitNormal ? $entry['debit'] : $entry['credit'];
            $reduced = $isDebitNormal ? $entry['credit'] : $entry['debit'];

            return [
                'date' => $entry['journal_date'],
                'code' => $entry['journal_code'],
                'transaction_code' => $entry['transaction_code'],
                'source_label' => $this->friendlySourceName($entry['reference_type']),
                'description' => $entry['description'],
                'pic_name' => $entry['pic_name'],
                'added' => $added,
                'reduced' => $reduced,
                'running_balance' => $entry['running_balance'],
                'is_reversal' => $entry['reversed_journal_id'] !== null,
            ];
        }, $raw['entries']);

        return [
            'account' => $account,
            'label' => $this->friendlyAccountName($account->account_code, $account->account_name),
            'usage_note' => $account->usage_note,
            'opening_balance' => $raw['opening_balance'],
            'total_added' => $isDebitNormal ? $raw['period_debit'] : $raw['period_credit'],
            'total_reduced' => $isDebitNormal ? $raw['period_credit'] : $raw['period_debit'],
            'closing_balance' => $raw['closing_balance'],
            'entries' => $entries,
        ];
    }

    /**
     * Laporan Untung & Rugi Sederhana + Ringkasan Uang & Harta Studio untuk orang awam.
     *
     * @return array<string, mixed>
     */
    public function buildSimpleProfitReport(string $startDate, string $endDate): array
    {
        $reportService = app(FinancialReportService::class);
        $income = $reportService->buildIncomeStatement($startDate, $endDate);
        $walletOverview = $this->getWalletOverview($startDate, $endDate);

        $assetCostAcc = CoaAccount::query()->where('account_code', '1-201')->first();
        $assetDeprAcc = CoaAccount::query()->where('account_code', '1-202')->first();

        $assetPurchaseValue = $assetCostAcc ? $this->computeCumulativeBalance($assetCostAcc, $endDate) : 0.0;
        $assetAccumulatedDepr = $assetDeprAcc ? $this->computeCumulativeBalance($assetDeprAcc, $endDate) : 0.0;
        $assetCurrentValue = max(0.0, (float) bcsub($this->fmt($assetPurchaseValue), $this->fmt($assetAccumulatedDepr), 2));

        $cashProfit = $income['cash_profit'];
        $estimatedOwnerShare = $cashProfit > 0 ? round($cashProfit * 0.80, 0) : 0.0;
        $estimatedManagerShare = $cashProfit > 0 ? round($cashProfit - $estimatedOwnerShare, 2) : 0.0;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'revenues' => array_map(fn (array $r): array => [
                'label' => $this->friendlyAccountName($r['account']->account_code, $r['account']->account_name),
                'amount' => $r['amount'],
            ], $income['revenues']),
            'expenses' => array_map(fn (array $e): array => [
                'label' => $this->friendlyAccountName($e['account']->account_code, $e['account']->account_name),
                'amount' => $e['amount'],
            ], $income['cash_expenses']),
            'total_income' => $income['total_revenue'],
            'total_expense' => $income['total_cash_expense'],
            'net_cash_profit' => $cashProfit,
            'non_cash_depreciation' => $income['total_non_cash_expense'],
            'profit_after_depreciation' => $income['net_accounting_profit'],
            'estimated_owner_80' => $estimatedOwnerShare,
            'estimated_manager_20' => $estimatedManagerShare,
            'wallets' => $walletOverview,
            'asset_purchase_value' => $assetPurchaseValue,
            'asset_accumulated_depreciation' => $assetAccumulatedDepr,
            'asset_current_value' => $assetCurrentValue,
        ];
    }

    /**
     * Export CSV ramah orang awam tanpa istilah akuntansi.
     */
    public function exportFriendlyCsv(string $startDate, string $endDate, ?CoaAccount $account = null): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        if ($account !== null) {
            $history = $this->buildFriendlyCategoryHistory($account, $startDate, $endDate);
            fputcsv($handle, ["Riwayat {$history['label']} - Yunas Studio", "{$startDate} s.d. {$endDate}"]);
            fputcsv($handle, ['Tanggal', 'Kode Catatan', 'Sumber', 'Keterangan', 'Masuk (+)', 'Keluar (-)', 'Saldo']);
            fputcsv($handle, [$startDate, '-', 'Saldo Awal', 'Saldo sebelum periode ini', '0', '0', number_format($history['opening_balance'], 2, '.', '')]);

            foreach ($history['entries'] as $row) {
                fputcsv($handle, [
                    $row['date'],
                    $row['code'],
                    $row['source_label'],
                    $row['description'] ?? '-',
                    number_format($row['added'], 2, '.', ''),
                    number_format($row['reduced'], 2, '.', ''),
                    number_format($row['running_balance'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, [$endDate, 'TOTAL', 'Saldo Akhir', 'Total periode', number_format($history['total_added'], 2, '.', ''), number_format($history['total_reduced'], 2, '.', ''), number_format($history['closing_balance'], 2, '.', '')]);
        } else {
            $summary = $this->buildFriendlyCategorySummary($startDate, $endDate);
            fputcsv($handle, ['Ringkasan Keuangan Sederhana Yunas Studio', "{$startDate} s.d. {$endDate}"]);
            fputcsv($handle, ['Kelompok', 'Nama Pos / Dompet', 'Saldo Awal', 'Masuk (+)', 'Keluar (-)', 'Saldo Akhir']);

            foreach ([
                ['Dompet & Titipan', $summary['wallets']],
                ['Pemasukan', $summary['income_categories']],
                ['Pengeluaran & Bagi Hasil', $summary['expense_categories']],
                ['Peralatan & Modal', $summary['other_categories']],
            ] as [$groupName, $items]) {
                foreach ($items as $item) {
                    fputcsv($handle, [
                        $groupName,
                        $item['label'],
                        number_format($item['opening'], 2, '.', ''),
                        number_format($item['added'], 2, '.', ''),
                        number_format($item['reduced'], 2, '.', ''),
                        number_format($item['closing'], 2, '.', ''),
                    ]);
                }
            }
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function computeCumulativeBalance(CoaAccount $account, string $asOfDate): float
    {
        $agg = JournalLine::query()
            ->join('TB_T_JOURNALS', 'TB_T_JOURNAL_LINES.journal_id', '=', 'TB_T_JOURNALS.id')
            ->where('TB_T_JOURNAL_LINES.coa_id', $account->id)
            ->where('TB_T_JOURNALS.journal_date', '<=', Carbon::parse($asOfDate)->toDateString())
            ->selectRaw('SUM(TB_T_JOURNAL_LINES.debit) as total_debit, SUM(TB_T_JOURNAL_LINES.credit) as total_credit')
            ->first();

        $debit = $this->fmt($agg->total_debit ?? 0);
        $credit = $this->fmt($agg->total_credit ?? 0);

        $balance = $account->normal_balance === 'D'
            ? bcsub($debit, $credit, 2)
            : bcsub($credit, $debit, 2);

        return (float) $balance;
    }

    private function fmt(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, '.', '');
    }
}
