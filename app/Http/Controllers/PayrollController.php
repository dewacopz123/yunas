<?php

namespace App\Http\Controllers;

use App\Models\Payroll;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrollService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $user = Auth::guard('web')->user();
        $canViewAll = $user !== null && $user->hasRole(['pemilik', 'manajer', 'keuangan']);

        $payrolls = Payroll::with(['user.role', 'kpiEvaluation', 'journal'])
            ->when(! $canViewAll, fn ($query) => $query->where('user_id', $user?->id))
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->get();

        $permanentStaff = User::query()
            ->where('employment_type', 'tetap')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('payrolls.index', compact('user', 'canViewAll', 'payrolls', 'permanentStaff'));
    }

    public function calculate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:TB_M_USERS,id'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $staff = User::findOrFail($data['user_id']);
        $payroll = $this->payrollService->calculateMonthlyPayroll($staff, $data['period_month']);

        return back()->with('success', "Draft payroll {$staff->name} ({$payroll->period_month}) dihitung: Rp ".number_format((float) $payroll->total_payout, 0, ',', '.'));
    }

    public function approve(Request $request, Payroll $payroll): RedirectResponse
    {
        $this->auditLogService->record(
            (int) Auth::guard('web')->id(),
            'approve_payroll',
            'TB_T_PAYROLLS',
            $payroll->id,
            ['payment_status' => $payroll->payment_status],
            ['approved_for_disbursement' => true]
        );

        return back()->with('success', "Pencairan payroll #{$payroll->id} disetujui oleh Pemilik.");
    }

    public function pay(Request $request, Payroll $payroll): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:kas,transfer'],
            'paid_date' => ['nullable', 'date'],
        ]);

        $paid = $this->payrollService->approveAndPayPayroll(
            $payroll,
            (int) Auth::guard('web')->id(),
            $data['payment_method'],
            $data['paid_date'] ?? null
        );

        return back()->with('success', "Payroll #{$paid->id} dicairkan dengan jurnal {$paid->journal?->journal_code}.");
    }
}
