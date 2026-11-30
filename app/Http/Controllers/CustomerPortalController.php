<?php

namespace App\Http\Controllers;

use App\Models\Additional;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SelectedPhoto;
use App\Services\SalePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function __construct(
        private readonly SalePaymentService $salePaymentService,
    ) {}

    public function showLogin(): View
    {
        return view('portal.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $customer = Customer::query()->where('phone', $data['phone'])->first();

        if ($customer === null || $customer->portal_password === null || ! Hash::check($data['password'], $customer->portal_password)) {
            return back()->withErrors(['phone' => 'Nomor HP atau password portal pelanggan tidak sesuai.'])->onlyInput('phone');
        }

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('portal.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    public function index(Request $request): View
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $sales = Sale::with(['package', 'addons'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('id')
            ->get();

        $selectedSaleId = $request->integer('sale_id') ?: ($sales->first()?->id);
        $activeSale = $selectedSaleId ? $sales->firstWhere('id', $selectedSaleId) : null;

        $photos = $activeSale
            ? $this->salePaymentService->searchSelectedPhotos(
                $activeSale,
                $request->string('q')->toString(),
                $request->string('selection_type')->toString(),
                $request->string('status')->toString()
            )
            : collect();

        $additionals = Additional::query()->where('is_active', true)->orderBy('name')->get();

        return view('portal.index', compact('customer', 'sales', 'activeSale', 'photos', 'additionals'));
    }

    public function selectPhoto(Request $request, Sale $sale): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        abort_if($customer === null || $sale->customer_id !== $customer->id, 403);

        $data = $request->validate([
            'file_url' => ['required', 'string', 'max:255'],
            'selection_type' => ['required', 'in:edit,print,extra_addon'],
            'print_size' => ['nullable', 'string', 'max:50'],
            'qty' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string'],
        ]);

        SelectedPhoto::create([
            'sale_id' => $sale->id,
            'file_url' => $data['file_url'],
            'selection_type' => $data['selection_type'],
            'print_size' => $data['print_size'] ?? null,
            'qty' => $data['qty'],
            'status' => 'submitted',
            'note' => $data['note'] ?? null,
            'created_at' => now(),
        ]);

        return back()->with('success', 'Pilihan foto berhasil dikirim.');
    }

    public function requestAddon(Request $request, Sale $sale): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();
        abort_if($customer === null || $sale->customer_id !== $customer->id, 403);

        $data = $request->validate([
            'additional_id' => ['required', 'integer', 'exists:TB_M_ADDITIONALS,id'],
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $additional = Additional::findOrFail($data['additional_id']);
        $this->salePaymentService->requestAddon($sale, $additional, (int) $data['qty'], 'portal_customer');

        return back()->with('success', 'Permintaan add-on diajukan dan menunggu persetujuan Keuangan/Admin.');
    }
}
