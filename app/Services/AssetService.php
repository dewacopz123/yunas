<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDepreciation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AssetService
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function generateAssetCode(): string
    {
        $next = (int) (Asset::query()->max('id') ?? 0) + 1;
        do {
            $code = 'AST-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $exists = Asset::query()->where('asset_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    /**
     * Ajukan pengadaan aset baru (status awal: pending menunggu approval Pemilik).
     */
    public function requestAsset(array $data, int $requestedBy): Asset
    {
        return Asset::create([
            'asset_code' => $data['asset_code'] ?? $this->generateAssetCode(),
            'asset_name' => $data['asset_name'],
            'requested_by' => $requestedBy,
            'acquisition_cost' => round((float) $data['acquisition_cost'], 2),
            'useful_life_months' => (int) ($data['useful_life_months'] ?? 60),
            'status' => 'pending',
        ]);
    }

    /**
     * Setujui pengadaan aset oleh Pemilik: status aktif + jurnal 1-201 D / 3-101 K.
     */
    public function approveAsset(Asset $asset, int $ownerId, ?string $acquisitionDate = null): Asset
    {
        if ($asset->status !== 'pending') {
            throw new InvalidArgumentException('Hanya pengajuan aset berstatus pending yang dapat disetujui.');
        }

        return DB::transaction(function () use ($asset, $ownerId, $acquisitionDate): Asset {
            $acqDate = $acquisitionDate ?? now()->toDateString();
            $cost = round((float) $asset->acquisition_cost, 2);

            $journal = $this->journalService->createBalancedJournal([
                'transaction_code' => $asset->asset_code,
                'journal_date' => $acqDate,
                'reference_type' => 'asset',
                'reference_id' => $asset->id,
                'description' => "Pengadaan Aset {$asset->asset_code} ({$asset->asset_name}) - Dana Pemilik",
                'created_by' => $ownerId,
            ], [
                ['account_code' => '1-201', 'debit' => $cost, 'credit' => 0],
                ['account_code' => '3-101', 'debit' => 0, 'credit' => $cost],
            ]);

            $asset->update([
                'status' => 'aktif',
                'approved_by' => $ownerId,
                'acquisition_date' => $acqDate,
                'journal_id' => $journal->id,
            ]);

            $this->auditLogService->record(
                $ownerId,
                'approve_asset',
                'TB_M_ASSETS',
                $asset->id,
                ['status' => 'pending'],
                ['status' => 'aktif', 'journal_id' => $journal->id]
            );

            return $asset->fresh(['journal.lines.coaAccount', 'requester', 'approver']);
        });
    }

    /**
     * Tolak pengadaan aset oleh Pemilik beserta alasan penolakan.
     */
    public function rejectAsset(Asset $asset, int $ownerId, string $reason): Asset
    {
        if ($asset->status !== 'pending') {
            throw new InvalidArgumentException('Hanya pengajuan aset berstatus pending yang dapat ditolak.');
        }

        $asset->update([
            'status' => 'ditolak',
            'approved_by' => $ownerId,
            'rejection_note' => $reason,
        ]);

        $this->auditLogService->record(
            $ownerId,
            'reject_asset',
            'TB_M_ASSETS',
            $asset->id,
            ['status' => 'pending'],
            ['status' => 'ditolak'],
            $reason
        );

        return $asset->fresh();
    }

    /**
     * Ubah status perawatan atau nonaktif aset.
     */
    public function updateStatus(Asset $asset, string $status, int $actorId, ?string $note = null): Asset
    {
        if (! in_array($status, ['aktif', 'rawat', 'non_aktif'], true)) {
            throw new InvalidArgumentException('Status pemeliharaan aset tidak valid.');
        }

        $oldStatus = $asset->status;
        $asset->update(['status' => $status]);

        $this->auditLogService->record(
            $actorId,
            'update_asset_status',
            'TB_M_ASSETS',
            $asset->id,
            ['status' => $oldStatus],
            ['status' => $status],
            $note
        );

        return $asset->fresh();
    }

    /**
     * Catat depresiasi garis lurus bulanan (5-105 D / 1-202 K) ke TB_T_ASSET_DEPRECIATIONS.
     */
    public function recordMonthlyDepreciation(
        Asset $asset,
        string $periodMonth,
        int $actorId,
        ?string $journalDate = null,
    ): AssetDepreciation {
        if (! preg_match('/^\d{4}-\d{2}$/', $periodMonth)) {
            throw new InvalidArgumentException('Format period_month harus YYYY-MM.');
        }

        if (! in_array($asset->status, ['aktif', 'rawat'], true)) {
            throw new InvalidArgumentException('Depresiasi hanya berlaku untuk aset berstatus aktif atau rawat.');
        }

        if (AssetDepreciation::query()->where('asset_id', $asset->id)->where('period_month', $periodMonth)->exists()) {
            throw new InvalidArgumentException("Depresiasi aset {$asset->asset_code} untuk periode {$periodMonth} sudah tercatat.");
        }

        return DB::transaction(function () use ($asset, $periodMonth, $actorId, $journalDate): AssetDepreciation {
            $cost = round((float) $asset->acquisition_cost, 2);
            $prevAccumulated = round((float) $asset->depreciations()->sum('depreciation_amount'), 2);
            $remaining = round($cost - $prevAccumulated, 2);

            if ($remaining <= 0) {
                throw new InvalidArgumentException("Nilai buku aset {$asset->asset_code} sudah habis terdepresiasi.");
            }

            $monthlyAmount = round($cost / max(1, (int) $asset->useful_life_months), 2);
            $depreciationAmount = min($monthlyAmount, $remaining);
            $accumulatedAmount = round($prevAccumulated + $depreciationAmount, 2);
            $bookValue = max(0.0, round($cost - $accumulatedAmount, 2));

            $date = $journalDate ?? "{$periodMonth}-28";

            $journal = $this->journalService->createBalancedJournal([
                'transaction_code' => $asset->asset_code,
                'journal_date' => $date,
                'reference_type' => 'depr',
                'reference_id' => $asset->id,
                'description' => "Depresiasi {$asset->asset_code} ({$asset->asset_name}) periode {$periodMonth}",
                'created_by' => $actorId,
            ], [
                ['account_code' => '5-105', 'debit' => $depreciationAmount, 'credit' => 0],
                ['account_code' => '1-202', 'debit' => 0, 'credit' => $depreciationAmount],
            ]);

            $depreciation = AssetDepreciation::create([
                'asset_id' => $asset->id,
                'journal_id' => $journal->id,
                'period_month' => $periodMonth,
                'depreciation_amount' => $depreciationAmount,
                'accumulated_amount' => $accumulatedAmount,
                'book_value' => $bookValue,
            ]);

            $this->auditLogService->record(
                $actorId,
                'depreciate_asset',
                'TB_T_ASSET_DEPRECIATIONS',
                $depreciation->id,
                null,
                [
                    'asset_id' => $asset->id,
                    'period_month' => $periodMonth,
                    'depreciation_amount' => $depreciationAmount,
                    'journal_id' => $journal->id,
                ]
            );

            return $depreciation->fresh('journal.lines.coaAccount');
        });
    }
}
