<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\KpiEvaluation;
use App\Models\Payroll;
use App\Models\ProfitSharing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PayrollService
{
    public function __construct(
        private readonly ProfitSharingService $profitSharingService,
        private readonly JournalService $journalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Hitung Bonus A (Omzet Tim): hanya cair jika Laba Kas >= 0 dan omzet memenuhi tier.
     */
    public function computeBonusA(float $totalRevenue, float $cashProfit): float
    {
        if ($cashProfit < 0) {
            return 0.0;
        }

        $minTarget = (float) (AppSetting::getValue('bonus_a_min_omzet', '15000000'));
        $midTarget = (float) (AppSetting::getValue('bonus_a_target_omzet', '20000000'));
        $stretchTarget = (float) (AppSetting::getValue('bonus_a_stretch_omzet', '25000000'));

        if ($totalRevenue >= $stretchTarget) {
            return 300000.0;
        }

        if ($totalRevenue >= $midTarget) {
            return 200000.0;
        }

        if ($totalRevenue >= $minTarget) {
            return 100000.0;
        }

        return 0.0;
    }

    /**
     * Hitung Bonus B (Kinerja Individu) sesuai SK Bonus 1 Nov 2026.
     */
    public function computeBonusB(?KpiEvaluation $kpi): float
    {
        if ($kpi === null || $kpi->major_violation) {
            return 0.0;
        }

        $score = (float) $kpi->total_score;
        if ($score < 75.0) {
            return 0.0;
        }

        if ($score >= 105.0) {
            return 200000.0;
        }

        if ($score >= 90.0) {
            return 150000.0;
        }

        return 100000.0;
    }

    /**
     * Hitung dan simpan draft payroll bulanan pegawai tetap pada TB_T_PAYROLLS.
     * Gaji pokok dibayarkan bulat dan TIDAK pernah dipotong oleh KPI.
     */
    public function calculateMonthlyPayroll(User $user, string $periodMonth): Payroll
    {
        if ($user->employment_type !== 'tetap') {
            throw new InvalidArgumentException('Payroll bulanan hanya untuk pegawai tetap; upah freelance dicatat lewat modul Expense (5-102).');
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            throw new InvalidArgumentException('Format period_month harus YYYY-MM.');
        }

        $existing = Payroll::query()->where('user_id', $user->id)->where('period_month', $periodMonth)->first();
        if ($existing !== null && $existing->payment_status === 'paid') {
            throw new InvalidArgumentException("Payroll {$user->name} periode {$periodMonth} sudah dibayarkan.");
        }

        $profitSharing = ProfitSharing::query()->where('period_month', $periodMonth)->first();
        if ($profitSharing !== null) {
            $totalRevenue = (float) $profitSharing->total_revenue;
            $cashProfit = (float) $profitSharing->cash_profit;
        } else {
            $summary = $this->profitSharingService->computeCashSummary($periodMonth);
            $totalRevenue = $summary['total_revenue'];
            $cashProfit = $summary['cash_profit'];
        }

        $kpi = KpiEvaluation::query()
            ->where('user_id', $user->id)
            ->where('period_month', $periodMonth)
            ->first();

        $baseSalary = round((float) $user->base_salary, 2);
        $bonusA = $this->computeBonusA($totalRevenue, $cashProfit);
        $bonusB = $this->computeBonusB($kpi);
        $totalPayout = round($baseSalary + $bonusA + $bonusB, 2);

        return Payroll::updateOrCreate(
            [
                'user_id' => $user->id,
                'period_month' => $periodMonth,
            ],
            [
                'kpi_id' => $kpi?->id,
                'base_salary' => $baseSalary,
                'bonus_a_omzet' => $bonusA,
                'bonus_b_kpi' => $bonusB,
                'total_payout' => $totalPayout,
                'payment_status' => 'draft',
            ]
        );
    }

    /**
     * Approve & cairkan payroll (maksimal tanggal 10 bulan berikutnya) dengan jurnal 5-103 & 5-104.
     */
    public function approveAndPayPayroll(
        Payroll $payroll,
        int $ownerId,
        string $paymentMethod = 'transfer',
        ?string $paidDate = null,
    ): Payroll {
        if ($payroll->payment_status === 'paid') {
            throw new InvalidArgumentException('Payroll ini sudah berstatus paid.');
        }

        $payDate = $paidDate ?? Carbon::createFromFormat('Y-m', $payroll->period_month)
            ->addMonthNoOverflow()
            ->day(10)
            ->toDateString();

        $maxAllowedDate = Carbon::createFromFormat('Y-m', $payroll->period_month)
            ->addMonthNoOverflow()
            ->day(10);

        if (Carbon::parse($payDate)->gt($maxAllowedDate)) {
            throw new InvalidArgumentException("Tanggal pencairan payroll maksimal tanggal 10 bulan berikutnya ({$maxAllowedDate->toDateString()}).");
        }

        return DB::transaction(function () use ($payroll, $ownerId, $paymentMethod, $payDate): Payroll {
            $baseSalary = round((float) $payroll->base_salary, 2);
            $totalBonus = round((float) $payroll->bonus_a_omzet + (float) $payroll->bonus_b_kpi, 2);
            $totalPayout = round($baseSalary + $totalBonus, 2);

            if ($totalPayout <= 0) {
                throw new InvalidArgumentException('Total pencairan payroll harus lebih besar dari 0.');
            }

            $lines = [];
            if ($baseSalary > 0) {
                $lines[] = ['account_code' => '5-103', 'debit' => $baseSalary, 'credit' => 0];
            }
            if ($totalBonus > 0) {
                $lines[] = ['account_code' => '5-104', 'debit' => $totalBonus, 'credit' => 0];
            }

            $cashBankCode = $this->journalService->resolveCashOrBankCode($paymentMethod);
            $lines[] = ['account_code' => $cashBankCode, 'debit' => 0, 'credit' => $totalPayout];

            $payroll->loadMissing('user');

            $journal = $this->journalService->createBalancedJournal([
                'transaction_code' => "PAY-{$payroll->period_month}-{$payroll->user_id}",
                'journal_date' => $payDate,
                'reference_type' => 'pay',
                'reference_id' => $payroll->id,
                'pic_name' => $payroll->user?->name,
                'description' => "Pencairan Gaji & Bonus {$payroll->user?->name} ({$payroll->period_month})",
                'created_by' => $ownerId,
            ], $lines);

            $payroll->update([
                'payment_status' => 'paid',
                'paid_date' => $payDate,
                'journal_id' => $journal->id,
            ]);

            $this->auditLogService->record(
                $ownerId,
                'pay_payroll',
                'TB_T_PAYROLLS',
                $payroll->id,
                ['payment_status' => 'draft'],
                ['payment_status' => 'paid', 'paid_date' => $payDate, 'journal_id' => $journal->id]
            );

            return $payroll->fresh(['journal.lines.coaAccount', 'user', 'kpiEvaluation']);
        });
    }
}
