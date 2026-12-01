<?php

namespace App\Http\Controllers;

use App\Models\CoaAccount;
use App\Services\GeneralLedgerService;
use App\Services\SimpleFinanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GeneralLedgerController extends Controller
{
    public function __construct(
        private readonly GeneralLedgerService $ledgerService,
        private readonly SimpleFinanceService $simpleFinanceService,
    ) {}

    public function index(Request $request): View
    {
        $periodMonthParam = $request->string('period_month')->toString() ?: null;
        $startDateParam = $request->string('start_date')->toString() ?: null;
        $endDateParam = $request->string('end_date')->toString() ?: null;
        $selectedCoaId = $request->integer('coa_id') ?: null;

        if ($request->string('mode')->toString() === 'month') {
            $startDateParam = null;
            $endDateParam = null;
        }

        $range = $this->ledgerService->resolveDateRange($periodMonthParam, $startDateParam, $endDateParam);
        $summary = $this->simpleFinanceService->buildFriendlyCategorySummary($range['start_date'], $range['end_date']);
        $accounts = CoaAccount::query()->orderBy('account_code')->get();

        $selectedAccount = $selectedCoaId ? $accounts->firstWhere('id', $selectedCoaId) : null;
        $selectedHistory = $selectedAccount
            ? $this->simpleFinanceService->buildFriendlyCategoryHistory($selectedAccount, $range['start_date'], $range['end_date'])
            : null;

        return view('ledger.index', [
            'summary' => $summary,
            'accounts' => $accounts,
            'friendlyLabels' => SimpleFinanceService::FRIENDLY_ACCOUNT_LABELS,
            'selectedAccount' => $selectedAccount,
            'selectedHistory' => $selectedHistory,
            'periodMonth' => $range['period_month'],
            'startDate' => $range['start_date'],
            'endDate' => $range['end_date'],
        ]);
    }

    public function reports(Request $request): View
    {
        $periodMonthParam = $request->string('period_month')->toString() ?: null;
        $startDateParam = $request->string('start_date')->toString() ?: null;
        $endDateParam = $request->string('end_date')->toString() ?: null;

        if ($request->string('mode')->toString() === 'month') {
            $startDateParam = null;
            $endDateParam = null;
        }

        $range = $this->ledgerService->resolveDateRange($periodMonthParam, $startDateParam, $endDateParam);
        $report = $this->simpleFinanceService->buildSimpleProfitReport($range['start_date'], $range['end_date']);

        return view('reports.index', [
            'periodMonth' => $range['period_month'],
            'startDate' => $range['start_date'],
            'endDate' => $range['end_date'],
            'report' => $report,
        ]);
    }

    public function export(Request $request): Response
    {
        $range = $this->ledgerService->resolveDateRange(
            $request->string('period_month')->toString() ?: null,
            $request->string('start_date')->toString() ?: null,
            $request->string('end_date')->toString() ?: null,
        );

        $selectedCoaId = $request->integer('coa_id') ?: null;
        $account = $selectedCoaId ? CoaAccount::findOrFail($selectedCoaId) : null;

        $csv = $this->simpleFinanceService->exportFriendlyCsv($range['start_date'], $range['end_date'], $account);
        $suffix = $account ? str_replace([' ', '/'], '-', strtolower($this->simpleFinanceService->friendlyAccountName($account->account_code))) : 'ringkasan';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"keuangan-sederhana-{$suffix}-{$range['start_date']}_{$range['end_date']}.csv\"",
        ]);
    }
}
