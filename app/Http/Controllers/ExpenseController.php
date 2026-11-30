<?php

namespace App\Http\Controllers;

use App\Models\CoaAccount;
use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenseService,
    ) {}

    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();
        $openExpenseId = $request->integer('open') ?: null;

        $expenses = Expense::with(['items.coaAccount', 'journal', 'recorder', 'verifier'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('expense_code', 'like', "%{$q}%")
                        ->orWhere('category', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%")
                        ->orWhereHas('items', fn ($iq) => $iq->where('item_name', 'like', "%{$q}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('payment_status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $expenseCoas = CoaAccount::query()
            ->whereIn('account_code', ['5-101', '5-102'])
            ->orderBy('account_code')
            ->get();

        return view('expenses.index', compact('expenses', 'expenseCoas', 'q', 'status', 'openExpenseId'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('items')) {
            $data = $request->validate([
                'expense_date' => ['required', 'date'],
                'category' => ['required', 'string', 'max:60'],
                'description' => ['nullable', 'string', 'max:191'],
                'receipt_file' => ['required', 'string', 'max:255'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.coa_code' => ['required', 'string', 'exists:TB_M_COA_ACCOUNTS,account_code'],
                'items.*.item_name' => ['required', 'string', 'max:100'],
                'items.*.qty' => ['required', 'integer', 'min:1'],
                'items.*.unit_price' => ['required', 'numeric', 'min:1'],
            ]);

            $items = array_values(array_map(fn (array $row): array => [
                'coa_code' => $row['coa_code'],
                'item_name' => $row['item_name'],
                'qty' => (int) $row['qty'],
                'unit_price' => (float) $row['unit_price'],
            ], $data['items']));
        } else {
            $data = $request->validate([
                'expense_date' => ['required', 'date'],
                'category' => ['required', 'string', 'max:60'],
                'description' => ['nullable', 'string', 'max:191'],
                'receipt_file' => ['required', 'string', 'max:255'],
                'coa_code' => ['required', 'string', 'exists:TB_M_COA_ACCOUNTS,account_code'],
                'item_name' => ['required', 'string', 'max:100'],
                'qty' => ['required', 'integer', 'min:1'],
                'unit_price' => ['required', 'numeric', 'min:1'],
            ]);

            $items = [[
                'coa_code' => $data['coa_code'],
                'item_name' => $data['item_name'],
                'qty' => (int) $data['qty'],
                'unit_price' => (float) $data['unit_price'],
            ]];
        }

        $expense = $this->expenseService->createExpense([
            'expense_date' => $data['expense_date'],
            'category' => $data['category'],
            'description' => $data['description'] ?? null,
            'input_source' => 'new',
            'receipt_file' => $data['receipt_file'],
        ], $items, (int) Auth::guard('web')->id());

        return redirect()
            ->route('expenses.index', ['open' => $expense->id])
            ->with('success', "Pengeluaran {$expense->expense_code} dengan ".count($items).' barang berhasil dicatat.');
    }

    public function copyPrevious(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['nullable', 'date'],
        ]);

        $copied = $this->expenseService->copyFromPreviousExpense(
            $expense,
            $data['expense_date'] ?? now()->toDateTimeString(),
            (int) Auth::guard('web')->id()
        );

        return redirect()
            ->route('expenses.index', ['open' => $copied->id])
            ->with('success', "Pos pengeluaran disalin menjadi {$copied->expense_code}.");
    }

    public function toggleItemVerification(ExpenseItem $item): RedirectResponse
    {
        $this->expenseService->toggleItemVerification($item, ! $item->is_verified, (int) Auth::guard('web')->id());

        return redirect()
            ->route('expenses.index', ['open' => $item->expense_id])
            ->with('success', "Status verifikasi item {$item->item_name} diperbarui.");
    }

    public function verify(Expense $expense): RedirectResponse
    {
        $this->expenseService->verifyExpense($expense, (int) Auth::guard('web')->id());

        return redirect()
            ->route('expenses.index', ['open' => $expense->id])
            ->with('success', "Nota {$expense->expense_code} terverifikasi.");
    }

    public function pay(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:kas,transfer,qris'],
        ]);

        $paid = $this->expenseService->markPaidAndPostJournal($expense, $data['payment_method'], (int) Auth::guard('web')->id());

        return redirect()
            ->route('expenses.index', ['open' => $paid->id])
            ->with('success', "Pengeluaran {$paid->expense_code} dibayar dan jurnal {$paid->journal?->journal_code} terbentuk.");
    }
}
