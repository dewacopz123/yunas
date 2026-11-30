<?php

namespace App\Http\Controllers;

use App\Models\CoaAccount;
use App\Models\Journal;
use App\Models\ProfitSharing;
use App\Services\AuditLogService;
use App\Services\JournalService;
use App\Services\ProfitSharingService;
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
        private readonly AuditLogService $auditLogService,
    ) {}

    public function journalsIndex(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $referenceType = $request->string('reference_type')->toString();
        $coaId = $request->integer('coa_id') ?: null;

        $journals = Journal::with(['lines.coaAccount', 'reversedJournal', 'creator'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('journal_code', 'like', "%{$q}%")
                        ->orWhere('transaction_code', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhere('pic_name', 'like', "%{$q}%");
                });
            })
            ->when($referenceType !== '', fn ($query) => $query->where('reference_type', $referenceType))
            ->when($coaId !== null, fn ($query) => $query->whereHas('lines', fn ($lq) => $lq->where('coa_id', $coaId)))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $coaAccounts = CoaAccount::query()->orderBy('account_code')->get();
        $lockedPeriods = ProfitSharing::query()
            ->where('status', 'final')
            ->orderByDesc('period_month')
            ->pluck('period_month')
            ->all();

        return view('journals.index', compact('journals', 'coaAccounts', 'q', 'referenceType', 'coaId', 'lockedPeriods'));
    }

    public function storeJournal(Request $request): RedirectResponse
    {
        $actorId = (int) Auth::guard('web')->id();

        if ($request->has('lines')) {
            $data = $request->validate([
                'journal_date' => ['required', 'date'],
                'reference_type' => ['required', 'in:adj,sale,payment,exp,asset,depr,pay,bap'],
                'transaction_code' => ['nullable', 'string', 'max:30'],
                'pic_name' => ['nullable', 'string', 'max:100'],
                'description' => ['required', 'string', 'max:500'],
                'lines' => ['required', 'array', 'min:2'],
                'lines.*.coa_id' => ['required', 'integer', 'exists:TB_M_COA_ACCOUNTS,id'],
                'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
                'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            ]);

            $lines = array_values(array_map(fn (array $row): array => [
                'coa_id' => (int) $row['coa_id'],
                'debit' => (float) ($row['debit'] ?? 0),
                'credit' => (float) ($row['credit'] ?? 0),
            ], $data['lines']));
        } else {
            $data = $request->validate([
                'journal_date' => ['required', 'date'],
                'reference_type' => ['required', 'in:adj,sale,payment,exp,asset,depr,pay,bap'],
                'debit_coa_id' => ['required', 'integer', 'exists:TB_M_COA_ACCOUNTS,id'],
                'credit_coa_id' => ['required', 'integer', 'exists:TB_M_COA_ACCOUNTS,id', 'different:debit_coa_id'],
                'amount' => ['required', 'numeric', 'min:1'],
                'transaction_code' => ['nullable', 'string', 'max:30'],
                'pic_name' => ['nullable', 'string', 'max:100'],
                'description' => ['required', 'string', 'max:500'],
            ], [
                'credit_coa_id.different' => 'Credit Account harus berbeda dengan Debit Account.',
            ]);

            $amount = round((float) $data['amount'], 2);
            $lines = [
                ['coa_id' => (int) $data['debit_coa_id'], 'debit' => $amount, 'credit' => 0],
                ['coa_id' => (int) $data['credit_coa_id'], 'debit' => 0, 'credit' => $amount],
            ];
        }

        try {
            $journal = $this->journalService->createBalancedJournal([
                'transaction_code' => $data['transaction_code'] ?? null,
                'journal_date' => $data['journal_date'],
                'reference_type' => $data['reference_type'],
                'pic_name' => $data['pic_name'] ?? null,
                'description' => $data['description'],
                'created_by' => $actorId,
            ], $lines);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['journal' => $e->getMessage()])->withInput();
        }

        $this->auditLogService->record(
            $actorId,
            'create_manual_journal',
            'TB_T_JOURNALS',
            $journal->id,
            null,
            [
                'journal_code' => $journal->journal_code,
                'line_count' => count($lines),
                'journal_date' => $journal->journal_date,
            ],
            $data['description']
        );

        return redirect()
            ->route('journals.index')
            ->with('success', "Jurnal {$journal->journal_code} ({$journal->lines->count()} baris) berhasil dicatat secara berimbang.");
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

        return back()->with('success', "Jurnal pembalik {$reversal->journal_code} terbentuk untuk {$journal->journal_code}.");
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
            ->with('success', "Kalkulasi Bagi Hasil {$record->period_month} tersimpan (Status: {$record->status}).");
    }

    public function finalizeBap(Request $request, ProfitSharing $profitSharing): RedirectResponse
    {
        $data = $request->validate([
            'bap_date' => ['nullable', 'date'],
        ]);

        $final = $this->profitSharingService->finalizeBap($profitSharing, (int) Auth::guard('web')->id(), $data['bap_date'] ?? null);

        return back()->with('success', "BAP {$final->period_month} difinalisasi (Jurnal {$final->journal?->journal_code}).");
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
