<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
    ) {}

    public function index(): View
    {
        $assets = Asset::with(['requester', 'approver', 'journal', 'depreciations'])
            ->orderByDesc('id')
            ->get();

        return view('assets.index', compact('assets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_name' => ['required', 'string', 'max:100'],
            'acquisition_cost' => ['required', 'numeric', 'min:1'],
            'useful_life_months' => ['nullable', 'integer', 'min:1'],
        ]);

        $asset = $this->assetService->requestAsset($data, (int) Auth::guard('web')->id());

        return back()->with('success', "Pengajuan aset {$asset->asset_code} menunggu approval Pemilik.");
    }

    public function approve(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'acquisition_date' => ['nullable', 'date'],
        ]);

        $approved = $this->assetService->approveAsset($asset, (int) Auth::guard('web')->id(), $data['acquisition_date'] ?? null);

        return back()->with('success', "Aset {$approved->asset_code} disetujui dan jurnal {$approved->journal?->journal_code} terbentuk.");
    }

    public function reject(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'rejection_note' => ['required', 'string'],
        ]);

        $this->assetService->rejectAsset($asset, (int) Auth::guard('web')->id(), $data['rejection_note']);

        return back()->with('success', "Pengajuan aset {$asset->asset_code} ditolak.");
    }

    public function updateStatus(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:aktif,rawat,non_aktif'],
            'note' => ['nullable', 'string'],
        ]);

        $this->assetService->updateStatus($asset, $data['status'], (int) Auth::guard('web')->id(), $data['note'] ?? null);

        return back()->with('success', "Status aset {$asset->asset_code} diperbarui menjadi {$data['status']}.");
    }

    public function depreciate(Request $request, Asset $asset): RedirectResponse
    {
        $data = $request->validate([
            'period_month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $depr = $this->assetService->recordMonthlyDepreciation($asset, $data['period_month'], (int) Auth::guard('web')->id());

        return back()->with('success', "Depresiasi {$asset->asset_code} periode {$data['period_month']} tercatat (Jurnal {$depr->journal?->journal_code}).");
    }
}
