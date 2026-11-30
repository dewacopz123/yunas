<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DailyTask;
use App\Models\KpiEvaluation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AttendanceKpiService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Sinkronisasi batch presensi dari ADMS / Local Bridge secara idempoten (UNIQUE user_id, attendance_date).
     *
     * @param  list<array{
     *   user_id?: int,
     *   fingerprint_uid?: string,
     *   attendance_date: string,
     *   check_in?: string|null,
     *   check_out?: string|null,
     *   status?: string,
     * }>  $records
     * @return list<Attendance>
     */
    public function syncAttendanceBatch(array $records, string $syncSource = 'adms'): array
    {
        if (! in_array($syncSource, ['adms', 'manual_retry'], true)) {
            throw new InvalidArgumentException('sync_source harus adms atau manual_retry.');
        }

        return DB::transaction(function () use ($records, $syncSource): array {
            $synced = [];

            foreach ($records as $record) {
                $user = isset($record['user_id'])
                    ? User::find($record['user_id'])
                    : User::query()->where('fingerprint_uid', $record['fingerprint_uid'] ?? '')->first();

                if ($user === null) {
                    throw new InvalidArgumentException('User atau fingerprint_uid tidak ditemukan.');
                }

                $attendanceDate = Carbon::parse($record['attendance_date'])->toDateString();

                $synced[] = Attendance::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'attendance_date' => $attendanceDate,
                    ],
                    [
                        'check_in' => $record['check_in'] ?? null,
                        'check_out' => $record['check_out'] ?? null,
                        'sync_source' => $syncSource,
                        'status' => $record['status'] ?? 'hadir',
                    ]
                );
            }

            return $synced;
        });
    }

    /**
     * Tambah checklist KPI harian atau poin apresiasi non-KPI.
     */
    public function createDailyTask(array $data): DailyTask
    {
        return DailyTask::create([
            'user_id' => $data['user_id'],
            'sale_id' => $data['sale_id'] ?? null,
            'task_date' => Carbon::parse($data['task_date'])->toDateString(),
            'task_type' => $data['task_type'],
            'description' => $data['description'],
            'is_completed' => (bool) ($data['is_completed'] ?? false),
            'verification_status' => $data['verification_status'] ?? 'pending',
            'verified_by' => $data['verified_by'] ?? null,
            'review_note' => $data['review_note'] ?? null,
        ]);
    }

    /**
     * Verifikasi tugas harian oleh Manajer atau Pemilik.
     */
    public function verifyDailyTask(
        DailyTask $task,
        string $verificationStatus,
        int $verifierId,
        ?bool $isCompleted = null,
        ?string $reviewNote = null,
    ): DailyTask {
        if (! in_array($verificationStatus, ['pending', 'approved', 'revisi', 'rejected'], true)) {
            throw new InvalidArgumentException('Status verifikasi tugas tidak valid.');
        }

        $task->update([
            'verification_status' => $verificationStatus,
            'is_completed' => $isCompleted ?? ($verificationStatus === 'approved' ? true : $task->is_completed),
            'verified_by' => $verifierId,
            'review_note' => $reviewNote,
        ]);

        return $task->fresh();
    }

    /**
     * Hitung evaluasi KPI bulanan pegawai tetap:
     * - Freelance tidak masuk KPI.
     * - Hari libur tidak dihitung sebagai pembagi checklist harian.
     * - Poin apresiasi (maks 15) HANYA dihitung jika base_score >= 75.
     * - Skor maksimal = 115, batas keberatan = 3 hari kerja.
     *
     * @param  array{
     *   base_score?: float|int,
     *   appreciation_pts?: float|int,
     *   points_per_appreciation_task?: float|int,
     *   major_violation?: bool,
     *   status?: string,
     *   objection_deadline?: string,
     * }  $options
     */
    public function evaluateMonthlyKpi(User $user, string $periodMonth, int $evaluatorId, array $options = []): KpiEvaluation
    {
        if ($user->employment_type !== 'tetap') {
            throw new InvalidArgumentException('Penilaian KPI hanya berlaku bagi pegawai tetap (non-freelance).');
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            throw new InvalidArgumentException('Format period_month harus YYYY-MM.');
        }

        $startDate = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth()->toDateString();
        $endDate = Carbon::createFromFormat('Y-m', $periodMonth)->endOfMonth()->toDateString();

        if (isset($options['base_score'])) {
            $baseScore = min(100.0, max(0.0, round((float) $options['base_score'], 2)));
        } else {
            $holidayDates = Attendance::query()
                ->where('user_id', $user->id)
                ->whereBetween('attendance_date', [$startDate, $endDate])
                ->where('status', 'libur')
                ->pluck('attendance_date')
                ->map(fn ($date) => Carbon::parse($date)->toDateString())
                ->all();

            $checklistTasks = DailyTask::query()
                ->where('user_id', $user->id)
                ->where('task_type', 'checklist_kpi')
                ->whereBetween('task_date', [$startDate, $endDate])
                ->get()
                ->filter(fn (DailyTask $task) => ! in_array(Carbon::parse($task->task_date)->toDateString(), $holidayDates, true));

            $totalCount = $checklistTasks->count();
            $completedApprovedCount = $checklistTasks
                ->filter(fn (DailyTask $task) => $task->is_completed && $task->verification_status === 'approved')
                ->count();

            $baseScore = $totalCount > 0
                ? round(($completedApprovedCount / $totalCount) * 100, 2)
                : 0.0;
        }

        if (isset($options['appreciation_pts'])) {
            $rawAppreciation = (float) $options['appreciation_pts'];
        } else {
            $pointsPerTask = (float) ($options['points_per_appreciation_task'] ?? 5);
            $approvedAppreciationCount = DailyTask::query()
                ->where('user_id', $user->id)
                ->where('task_type', 'apresiasi_non_kpi')
                ->whereBetween('task_date', [$startDate, $endDate])
                ->where('is_completed', true)
                ->where('verification_status', 'approved')
                ->count();

            $rawAppreciation = $approvedAppreciationCount * $pointsPerTask;
        }

        // Aturan wajib SK Bonus: Poin apresiasi (maks 15) HANYA dihitung jika base_score >= 75
        $effectiveAppreciation = $baseScore >= 75.0
            ? min(15.0, max(0.0, round($rawAppreciation, 2)))
            : 0.0;

        $totalScore = min(115.0, round($baseScore + $effectiveAppreciation, 2));
        $objectionDeadline = isset($options['objection_deadline'])
            ? Carbon::parse($options['objection_deadline'])
            : $this->addBusinessDays(now(), 3);

        return KpiEvaluation::updateOrCreate(
            [
                'user_id' => $user->id,
                'period_month' => $periodMonth,
            ],
            [
                'evaluator_id' => $evaluatorId,
                'base_score' => $baseScore,
                'appreciation_pts' => $effectiveAppreciation,
                'total_score' => $totalScore,
                'major_violation' => (bool) ($options['major_violation'] ?? false),
                'status' => $options['status'] ?? 'approved',
                'objection_deadline' => $objectionDeadline,
            ]
        );
    }

    /**
     * Ajukan keberatan KPI oleh pegawai dalam batas waktu maksimal 3 hari kerja.
     */
    public function submitObjection(KpiEvaluation $kpi, int $userId, string $reason, ?Carbon $submittedAt = null): KpiEvaluation
    {
        if ($kpi->user_id !== $userId) {
            throw new InvalidArgumentException('Pegawai hanya dapat mengajukan keberatan untuk KPI dirinya sendiri.');
        }

        $now = $submittedAt ?? now();
        if ($kpi->objection_deadline !== null && $now->gt($kpi->objection_deadline)) {
            throw new InvalidArgumentException('Pengajuan keberatan ditolak karena melewati batas waktu 3 hari kerja.');
        }

        $kpi->update([
            'objection_status' => 'open',
            'status' => 'revisi',
        ]);

        $this->auditLogService->record(
            $userId,
            'kpi_objection',
            'TB_T_KPI_EVALUATIONS',
            $kpi->id,
            ['objection_status' => 'none'],
            ['objection_status' => 'open', 'status' => 'revisi'],
            $reason
        );

        return $kpi->fresh();
    }

    public function addBusinessDays(Carbon $date, int $days): Carbon
    {
        $cursor = $date->copy();
        $added = 0;

        while ($added < $days) {
            $cursor->addDay();
            if (! $cursor->isWeekend()) {
                $added++;
            }
        }

        return $cursor;
    }
}
