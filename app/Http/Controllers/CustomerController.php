<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $customers = Customer::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
            ->orderByDesc('id')
            ->get();

        return view('customers.index', compact('customers', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', 'unique:TB_M_CUSTOMERS,phone'],
            'email' => ['nullable', 'email', 'max:100'],
            'source' => ['required', 'in:web_booking,walk_in'],
            'portal_password' => ['nullable', 'string', 'min:4'],
        ]);

        Customer::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'source' => $data['source'],
            'portal_password' => isset($data['portal_password']) && $data['portal_password'] !== ''
                ? Hash::make($data['portal_password'])
                : null,
        ]);

        return back()->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', 'unique:TB_M_CUSTOMERS,phone,'.$customer->id],
            'email' => ['nullable', 'email', 'max:100'],
            'source' => ['required', 'in:web_booking,walk_in'],
        ]);

        $customer->update($data);

        return back()->with('success', 'Data pelanggan berhasil diperbarui.');
    }
}
