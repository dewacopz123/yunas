<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AttendanceKpiService;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\CoaAccountSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class PhaseFourAttendanceAndKpiTest extends TestCase
{
    use RefreshDatabase;

    private User $manajer;
    private User $fotografer;
    private User $freelancer;
    private AttendanceKpiService $kpiService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CoaAccountSeeder::class, AppSettingSeeder::class]);

        $roles = Role::query()->pluck('id', 'role_name');

        $this->manajer = User::create([
            'role_id' => $roles['manajer'],
            'name' => 'Manajer KPI',
            'username' => 'manajer_kpi',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 3500000,
            'is_active' => true,
        ]);

        $this->fotografer = User::create([
            'role_id' => $roles['fotografer'],
            'name' => 'Fotografer Tetap',
            'username' => 'foto_tetap',
            'password' => Hash::make('secret'),
            'employment_type' => 'tetap',
            'base_salary' => 2500000,
            'fingerprint_uid' => 'FP-FOTO-1',
            'is_active' => true,
        ]);

        $this->freelancer = User::create([
            'role_id' => $roles['fotografer'],
            'name' => 'Fotografer Freelance',
            'username' => 'foto_freelance',
            'password' => Hash::make('secret'),
            'employment_type' => 'freelance',
            'base_salary' => 0,
            'is_active' => true,
        ]);

        $this->kpiService = app(AttendanceKpiService::class);
    }

    public function test_adms_sync_endpoint_handles_retry_idempotently(): void
    {
        $payload = [
            'sync_source' => 'adms',
            'records' => [
                [
                    'fingerprint_uid' => 'FP-FOTO-1',
                    'attendance_date' => '2026-11-02',
                    'check_in' => '08:55:00',
                    'status' => 'hadir',
                ],
            ],
        ];

        $this->postJson('/api/adms/sync', $payload)->assertForbidden();

        $this->withHeaders(['X-ADMS-Token' => 'yunas-adms-local-bridge'])
            ->postJson('/api/adms/sync', $payload)
            ->assertOk()
            ->assertJson(['synced_count' => 1]);

        // Retry dengan check_out tanpa menduplikasi baris (UNIQUE user_id, attendance_date)
        $payload['sync_source'] = 'manual_retry';
        $payload['records'][0]['check_out'] = '17:05:00';

        $this->withHeaders(['X-ADMS-Token' => 'yunas-adms-local-bridge'])
            ->postJson('/api/adms/sync', $payload)
            ->assertOk();

        $this->assertDatabaseCount('TB_T_ATTENDANCES', 1);
        $this->assertDatabaseHas('TB_T_ATTENDANCES', [
            'user_id' => $this->fotografer->id,
            'attendance_date' => '2026-11-02',
            'check_out' => '17:05:00',
            'sync_source' => 'manual_retry',
        ]);
    }

    public function test_kpi_base_score_75_threshold_for_appreciation_holiday_exclusion_and_objection_deadline(): void
    {
        // Tandai 2026-11-08 sebagai hari libur
        $this->kpiService->syncAttendanceBatch([
            ['user_id' => $this->fotografer->id, 'attendance_date' => '2026-11-08', 'status' => 'libur'],
        ], 'adms');

        // 4 checklist di hari kerja (3 approved, 1 rejected -> 75.00), plus 1 checklist di hari libur (tidak masuk pembagi!)
        foreach (['2026-11-02', '2026-11-03', '2026-11-04'] as $d) {
            $t = $this->kpiService->createDailyTask([
                'user_id' => $this->fotografer->id,
                'task_date' => $d,
                'task_type' => 'checklist_kpi',
                'description' => 'Upload RAW tepat waktu',
            ]);
            $this->kpiService->verifyDailyTask($t, 'approved', $this->manajer->id);
        }
        $failedTask = $this->kpiService->createDailyTask([
            'user_id' => $this->fotografer->id,
            'task_date' => '2026-11-05',
            'task_type' => 'checklist_kpi',
            'description' => 'Cek lampu flash',
        ]);
        $this->kpiService->verifyDailyTask($failedTask, 'rejected', $this->manajer->id, false);

        // Tugas pada tanggal libur (tidak selesai, harus diabaikan dari pembagi)
        $this->kpiService->createDailyTask([
            'user_id' => $this->fotografer->id,
            'task_date' => '2026-11-08',
            'task_type' => 'checklist_kpi',
            'description' => 'Tugas hari libur',
        ]);

        // 3 poin apresiasi disetujui (3 x 5 = 15)
        for ($i = 1; $i <= 3; $i++) {
            $ap = $this->kpiService->createDailyTask([
                'user_id' => $this->fotografer->id,
                'task_date' => '2026-11-10',
                'task_type' => 'apresiasi_non_kpi',
                'description' => "Perawatan alat #{$i}",
            ]);
            $this->kpiService->verifyDailyTask($ap, 'approved', $this->manajer->id);
        }

        // Karena base_score == 75.00 (>= 75), apresiasi 15 dihitung -> total_score = 90.00
        $kpi = $this->kpiService->evaluateMonthlyKpi($this->fotografer, '2026-11', $this->manajer->id);
        $this->assertSame('75.00', $kpi->base_score);
        $this->assertSame('15.00', $kpi->appreciation_pts);
        $this->assertSame('90.00', $kpi->total_score);

        // Jika base_score < 75 (misal 74.99), apresiasi wajib menjadi 0
        $kpiLow = $this->kpiService->evaluateMonthlyKpi($this->fotografer, '2026-12', $this->manajer->id, [
            'base_score' => 74.99,
            'appreciation_pts' => 15,
        ]);
        $this->assertSame('0.00', $kpiLow->appreciation_pts);
        $this->assertSame('74.99', $kpiLow->total_score);

        // Freelance tidak boleh dievaluasi KPI
        $this->assertThrows(
            fn () => $this->kpiService->evaluateMonthlyKpi($this->freelancer, '2026-11', $this->manajer->id),
            InvalidArgumentException::class
        );

        // Keberatan valid sebelum deadline, ditolak jika lewat deadline 3 hari kerja
        $this->assertThrows(
            fn () => $this->kpiService->submitObjection($kpiLow, $this->fotografer->id, 'Telat', $kpiLow->objection_deadline->copy()->addMinute()),
            InvalidArgumentException::class
        );

        $objected = $this->kpiService->submitObjection($kpi, $this->fotografer->id, 'Checklist tanggal 5 sudah selesai');
        $this->assertSame('open', $objected->objection_status);
        $this->assertSame('revisi', $objected->status);
    }
}
