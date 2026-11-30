<?php

namespace App\Http\Controllers;

use App\Models\Additional;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Sale;
use App\Models\SaleAddon;
use App\Models\SalePayment;
use App\Services\SalePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(
        private readonly SalePaymentService $salePaymentService,
    ) {}

    public function index(Request $request): View
    {
        $sales = Sale::with(['customer', 'package', 'payments.journal', 'addons'])
            ->orderByDesc('id')
            ->get();

        $customers = Customer::query()->orderBy('name')->get();
        $packages = Package::query()->where('is_active', true)->orderBy('product_category')->get();
        $additionals = Additional::query()->where('is_active', true)->orderBy('name')->get();
        $pendingAddons = SaleAddon::with(['sale.customer', 'additional'])
            ->where('request_status', 'pending')
            ->orderByDesc('id')
            ->get();

        return view('sales.index', compact('sales', 'customers', 'packages', 'additionals', 'pendingAddons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:TB_M_CUSTOMERS,id'],
            'package_id' => ['required', 'integer', 'exists:TB_M_PACKAGES,id'],
            'order_source' => ['required', 'in:web_booking,walk_in'],
            'session_date' => ['nullable', 'date'],
            'session_time' => ['nullable', 'string'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
        ]);

        $sale = $this->salePaymentService->createOrder($data, (int) Auth::guard('web')->id());

        return back()->with('success', "Order {$sale->order_code} berhasil dibuat dengan snapshot harga terkunci.");
    }

    public function storePayment(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'payment_type' => ['required', 'in:dp,pelunasan,lunas,tambahan,refund'],
            'payment_method' => ['required', 'in:kas,transfer,qris,payment_gateway'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        $payment = $this->salePaymentService->recordPayment($sale, $data, (int) Auth::guard('web')->id());

        return back()->with('success', "Pembayaran {$payment->payment_code} dicatat dan jurnal {$payment->journal?->journal_code} terbentuk.");
    }

    public function voidPayment(Request $request, SalePayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'void_reason' => ['required', 'string', 'max:191'],
        ]);

        $this->salePaymentService->voidPayment($payment, (int) Auth::guard('web')->id(), $data['void_reason']);

        return back()->with('success', "Pembayaran {$payment->payment_code} di-void dengan jurnal pembalik.");
    }

    public function cancel(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'dp_resolution' => ['required', 'in:hangus,refund'],
            'reason' => ['required', 'string'],
            'refund_method' => ['nullable', 'in:kas,transfer,qris,payment_gateway'],
        ]);

        $this->salePaymentService->cancelOrder(
            $sale,
            $data['dp_resolution'],
            (int) Auth::guard('web')->id(),
            $data['reason'],
            $data['refund_method'] ?? 'kas'
        );

        return back()->with('success', "Order {$sale->order_code} dibatalkan ({$data['dp_resolution']}).");
    }

    public function updateDriveRaw(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'drive_link_raw' => ['required', 'string', 'max:255'],
        ]);

        $sale->update([
            'drive_link_raw' => $data['drive_link_raw'],
            'process_status' => 'pilih_foto',
        ]);

        return back()->with('success', "Link foto mentah {$sale->order_code} disimpan.");
    }

    public function updateDriveResult(Request $request, Sale $sale): RedirectResponse
    {
        $data = $request->validate([
            'drive_link_result' => ['required', 'string', 'max:255'],
        ]);

        $sale->update([
            'drive_link_result' => $data['drive_link_result'],
            'editing_completed_at' => now(),
            'process_status' => 'selesai',
        ]);

        return back()->with('success', "Link hasil edit {$sale->order_code} disimpan.");
    }

    public function reviewAddon(Request $request, SaleAddon $addon): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string'],
        ]);

        $this->salePaymentService->reviewAddon($addon, $data['decision'], (int) Auth::guard('web')->id(), $data['admin_note'] ?? null);

        return back()->with('success', "Add-on {$addon->item_name_snapshot} diproses ({$data['decision']}).");
    }
}
