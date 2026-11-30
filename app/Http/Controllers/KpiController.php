<?php

namespace App\Http\Controllers;

use App\Models\DailyTask;
use App\Models\KpiEvaluation;
use App\Models\User;
use App\Services\AttendanceKpiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KpiController extends Controller
{
    public function __construct(
        private readonly AttendanceKpiService $attendanceKpiService,
    ) {}

    public function index(): View
    {
        $user = Auth::guard('web')->user();
        $isSupervisor = $user !== null && $user->hasRole(['pemilik', 'manajer']);

        $tasks = DailyTask::with(['user', 'verifier'])
            ->when(! $isSupervisor, fn ($query) => $query->where('user_id', $user?->id))
            ->orderByDesc('task_date')
            ->orderByDesc('id')
            ->get();

        $evaluations = KpiEvaluation::with(['user', 'evaluator'])
            ->when(! $isSupervisor, fn ($query) => $query->where('user_id', $user?->id))
            ->orderByDesc('period_month')
            ->orderByDesc('id')
            ->get();

        $permanentStaff = User::query()
            ->where('employment_type', 'tetap')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('kpi.index', compact('user', 'isSupervisor', 'tasks', 'evaluations', 'permanentStaff'));
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:TB_M_USERS,id'],
            'task_date' => ['required', 'date'],
            'task_type' => ['required', 'in:checklist_kpi,apresiasi_non_kpi'],
            'description' => ['required', 'string', 'max:191'],
            'is_completed' => ['nullable', 'boolean'],
        ]);

        $this->attendanceKpiService->createDailyTask($data);

        return back()->with('success', 'Tugas harian berhasil dicatat.');
    }

    public function verifyTask(Request $request, DailyTask $task): RedirectResponse
    {
        $data = $request->validate([
            'verification_status' => ['required', 'in:approved,revisi,rejected'],
            'review_note' => ['nullable', 'string'],
        ]);

        $this->attendanceKpiService->verifyDailyTask(
            $task,
            $data['verification_status'],
            (int) Auth::guard('web')->id(),
            null,
            $data['review_note'] ?? null
        );

        return back()->with('success', "Tugas #{$task->id} diverifikasi ({$data['verification_status']}).");
    }

    public function evaluate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:TB_M_USERS,id'],
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'major_violation' => ['nullable', 'boolean'],
        ]);

        $staff = User::findOrFail($data['user_id']);
        $kpi = $this->attendanceKpiService->evaluateMonthlyKpi(
            $staff,
            $data['period_month'],
            (int) Auth::guard('web')->id(),
            ['major_violation' => (bool) ($data['major_violation'] ?? false)]
        );

        return back()->with('success', "KPI {$staff->name} ({$kpi->period_month}) = {$kpi->total_score} (Dasar {$kpi->base_score} + Apresiasi {$kpi->appreciation_pts}).");
    }

    public function submitObjection(Request $request, KpiEvaluation $kpi): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        $this->attendanceKpiService->submitObjection($kpi, (int) Auth::guard('web')->id(), $data['reason']);

        return back()->with('success', 'Keberatan KPI berhasil diajukan.');
    }
}
