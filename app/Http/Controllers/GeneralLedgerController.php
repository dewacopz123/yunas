<?php

namespace App\Http\Controllers;

use App\Models\CoaAccount;
use App\Services\FinancialReportService;
use App\Services\GeneralLedgerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GeneralLedgerController extends Controller
{
    public function __construct(
        private readonly GeneralLedgerService $ledgerService,
        private readonly FinancialReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $periodMonthParam = $request->string('period_month')->toString() ?: null;
        $startDateParam = $request->string('start_date')->toString() ?: null;
        $endDateParam = $request->string('end_date')->toString() ?: null;
        $accountType = $request->string('account_type')->toString() ?: null;
        $onlyActive = $request->boolean('only_active');
        $selectedCoaId = $request->integer('coa_id') ?: null;

        if ($request->string('mode')->toString() === 'month') {
            $startDateParam = null;
            $endDateParam = null;
        }

        $range = $this->ledgerService->resolveDateRange($periodMonthParam, $startDateParam, $endDateParam);
        $accounts = CoaAccount::query()->orderBy('account_code')->get();
        $summary = $this->ledgerService->buildSummary($range['start_date'], $range['end_date'], $accountType, $onlyActive);

        $selectedAccount = $selectedCoaId ? $accounts->firstWhere('id', $selectedCoaId) : null;
        $accountLedger = $selectedAccount
            ? $this->ledgerService->buildAccountLedger($selectedAccount, $range['start_date'], $range['end_date'])
            : null;

        return view('ledger.index', [
            'accounts' => $accounts,
            'summary' => $summary,
            'selectedAccount' => $selectedAccount,
            'accountLedger' => $accountLedger,
            'periodMonth' => $range['period_month'],
            'startDate' => $range['start_date'],
            'endDate' => $range['end_date'],
            'accountType' => $accountType,
            'onlyActive' => $onlyActive,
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
        $incomeStatement = $this->reportService->buildIncomeStatement($range['start_date'], $range['end_date']);
        $balanceSheet = $this->reportService->buildBalanceSheet($range['end_date']);

        return view('reports.index', [
            'periodMonth' => $range['period_month'],
            'startDate' => $range['start_date'],
            'endDate' => $range['end_date'],
            'incomeStatement' => $incomeStatement,
            'balanceSheet' => $balanceSheet,
        ]);
    }

    public function export(Request $request): Response
    {
        $range = $this->ledgerService->resolveDateRange(
            $request->string('period_month')->toString() ?: null,
            $request->string('start_date')->toString() ?: null,
            $request->string('end_date')->toString() ?: null,
        );

        $accountType = $request->string('account_type')->toString() ?: null;
        $selectedCoaId = $request->integer('coa_id') ?: null;
        $account = $selectedCoaId ? CoaAccount::findOrFail($selectedCoaId) : null;

        $csv = $this->ledgerService->exportCsv($range['start_date'], $range['end_date'], $account, $accountType);
        $suffix = $account ? $account->account_code : 'semua-akun';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"buku-besar-{$suffix}-{$range['start_date']}_{$range['end_date']}.csv\"",
        ]);
    }
}
