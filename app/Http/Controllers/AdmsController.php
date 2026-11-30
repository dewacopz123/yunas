<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceKpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdmsController extends Controller
{
    public function __construct(
        private readonly AttendanceKpiService $attendanceKpiService,
    ) {}

    public function index(): View
    {
        $attendances = Attendance::with('user')->orderByDesc('attendance_date')->orderByDesc('id')->get();
        $staff = User::query()->where('employment_type', 'tetap')->where('is_active', true)->orderBy('name')->get();

        return view('attendances.index', compact('attendances', 'staff'));
    }

    public function sync(Request $request): JsonResponse
    {
        $expectedToken = AppSetting::getValue('adms_sync_token', 'yunas-adms-local-bridge');
        $providedToken = $request->header('X-ADMS-Token');
        $webUser = Auth::guard('web')->user();

        $tokenValid = $providedToken !== null && hash_equals((string) $expectedToken, (string) $providedToken);
        $userAuthorized = $webUser !== null && $webUser->hasRole(['pemilik', 'manajer', 'keuangan']);

        if (! $tokenValid && ! $userAuthorized) {
            return response()->json(['message' => 'Unauthorized ADMS sync request.'], 403);
        }

        $data = $request->validate([
            'sync_source' => ['nullable', 'in:adms,manual_retry'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.user_id' => ['nullable', 'integer', 'exists:TB_M_USERS,id'],
            'records.*.fingerprint_uid' => ['nullable', 'string'],
            'records.*.attendance_date' => ['required', 'date'],
            'records.*.check_in' => ['nullable', 'string'],
            'records.*.check_out' => ['nullable', 'string'],
            'records.*.status' => ['required', 'in:hadir,izin,alpha,libur'],
        ]);

        $synced = $this->attendanceKpiService->syncAttendanceBatch(
            $data['records'],
            $data['sync_source'] ?? 'adms'
        );

        return response()->json([
            'message' => 'Sinkronisasi presensi berhasil.',
            'synced_count' => count($synced),
            'data' => $synced,
        ]);
    }

    public function manualRetry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:TB_M_USERS,id'],
            'attendance_date' => ['required', 'date'],
            'check_in' => ['nullable', 'string'],
            'check_out' => ['nullable', 'string'],
            'status' => ['required', 'in:hadir,izin,alpha,libur'],
        ]);

        $this->attendanceKpiService->syncAttendanceBatch([$data], 'manual_retry');

        return back()->with('success', 'Presensi manual_retry berhasil disinkronkan.');
    }
}
