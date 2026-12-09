<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = $request->user()->customers()->orderBy('name')->paginate(15);

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer()]);
    }

    public function store(Request $request)
    {
        $request->user()->customers()->create($this->validated($request));

        return redirect()->route('customers.index');
    }

    public function edit(Customer $customer)
    {
        $this->ownerOnly($customer);

        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->ownerOnly($customer);

        $customer->update($this->validated($request));

        return redirect()->route('customers.index');
    }

    public function destroy(Customer $customer)
    {
        $this->ownerOnly($customer);

        $customer->delete();

        return redirect()->route('customers.index');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'vat_number' => 'nullable|digits:15',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:255',
        ]);
    }

    private function ownerOnly(Customer $customer): void
    {
        abort_unless($customer->user_id === auth()->id(), 404);
    }
}