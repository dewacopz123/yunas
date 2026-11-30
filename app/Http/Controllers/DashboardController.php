<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Journal;
use App\Models\Payroll;
use App\Models\ProfitSharing;
use App\Models\Sale;
use App\Services\ProfitSharingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ProfitSharingService $profitSharingService,
    ) {}

    public function index(): View
    {
        $user = Auth::guard('web')->user();
        $currentMonth = now()->format('Y-m');
        $summary = $this->profitSharingService->computeCashSummary($currentMonth);

        $stats = [
            'customers_count' => Customer::query()->count(),
            'sales_count' => Sale::query()->count(),
            'expenses_count' => Expense::query()->count(),
            'assets_pending' => Asset::query()->where('status', 'pending')->count(),
            'journals_count' => Journal::query()->count(),
            'payrolls_draft' => Payroll::query()->where('payment_status', 'draft')->count(),
            'current_month' => $currentMonth,
            'cash_summary' => $summary,
            'latest_bap' => ProfitSharing::query()->orderByDesc('period_month')->first(),
        ];

        $recentAudits = AuditLog::with('user')->orderByDesc('id')->limit(8)->get();

        return view('dashboard', compact('user', 'stats', 'recentAudits'));
    }
}
