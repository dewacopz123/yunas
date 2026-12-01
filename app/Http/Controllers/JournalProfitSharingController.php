<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\ProfitSharing;
use App\Services\GeneralLedgerService;
use App\Services\JournalService;
use App\Services\ProfitSharingService;
use App\Services\SimpleFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class JournalProfitSharingController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly ProfitSharingService $profitSharingService,
        private readonly GeneralLedgerService $ledgerService,
        private readonly SimpleFinanceService $simpleFinanceService,
    ) {}

    public function journalsIndex(Request $request): View
    {
        $periodMonthParam = $request->string('period_month')->toString() ?: null;
        $startDateParam = $request->string('start_date')->toString() ?: null;
        $endDateParam = $request->string('end_date')->toString() ?: null;

        if ($request->string('mode')->toString() === 'month') {
            $startDateParam = null;
            $endDateParam = null;
        }

        $range = $this->ledgerService->resolveDateRange($periodMonthParam, $startDateParam, $endDateParam);
        $q = trim($request->string('q')->toString());
        $source = $request->string('source')->toString();
        $wallet = $request->string('wallet')->toString();

        $entries = $this->simpleFinanceService->paginateCashbook(
            $q,
            $source,
            $wallet,
            $range['start_date'],
            $range['end_date']
        );

        $walletOverview = $this->simpleFinanceService->getWalletOverview($range['start_date'], $range['end_date']);
        $sourceLabels = SimpleFinanceService::FRIENDLY_SOURCE_LABELS;

        return view('journals.index', [
            'entries' => $entries,
            'walletOverview' => $walletOverview,
            'sourceLabels' => $sourceLabels,
            'periodMonth' => $range['period_month'],
            'startDate' => $range['start_date'],
            'endDate' => $range['end_date'],
            'q' => $q,
            'source' => $source,
            'wallet' => $wallet,
        ]);
    }

    public function reverseJournal(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        try {
            $reversal = $this->journalService->createReversalJournal($journal, (int) Auth::guard('web')->id(), $data['reason']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reverse' => $e->getMessage()]);
        }

        return back()->with('success', "Catatan {$journal->journal_code} berhasil dibatalkan melalui catatan koreksi {$reversal->journal_code}.");
    }

    public function profitSharingIndex(Request $request): View
    {
        $periodMonth = $request->string('period_month')->toString() ?: now()->format('Y-m');
        $summary = $this->profitSharingService->computeCashSummary($periodMonth);
        $records = ProfitSharing::with(['journal', 'approver'])->orderByDesc('period_month')->get();
        $activeRecord = $records->firstWhere('period_month', $periodMonth);

        return view('profit-sharing.index', compact('periodMonth', 'summary', 'records', 'activeRecord'));
    }

    public function calculateProfitSharing(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $record = $this->profitSharingService->calculateAndSaveDraft($data['period_month']);

        return redirect()
            ->route('profit-sharing.index', ['period_month' => $data['period_month']])
            ->with('success', "Perhitungan Bagi Hasil {$record->period_month} tersimpan (Status: {$record->status}).");
    }

    public function finalizeBap(Request $request, ProfitSharing $profitSharing): RedirectResponse
    {
        $data = $request->validate([
            'bap_date' => ['nullable', 'date'],
        ]);

        $final = $this->profitSharingService->finalizeBap($profitSharing, (int) Auth::guard('web')->id(), $data['bap_date'] ?? null);

        return back()->with('success', "Bagi Hasil {$final->period_month} disetujui dan dicatat ke Catatan Kas ({$final->journal?->journal_code}).");
    }

    public function printBap(ProfitSharing $profitSharing): View
    {
        $profitSharing->load(['journal.lines.coaAccount', 'approver']);
        $summary = $this->profitSharingService->computeCashSummary($profitSharing->period_month);

        return view('profit-sharing.bap', compact('profitSharing', 'summary'));
    }

    public function exportExcel(string $periodMonth): Response
    {
        $csv = $this->profitSharingService->exportExcelCsv($periodMonth);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"bagi-hasil-{$periodMonth}.csv\"",
        ]);
    }
}
