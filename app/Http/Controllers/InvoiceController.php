<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\ZatcaQr;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function create()
    {
        return view('invoices.create');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        // Summary numbers
        $stats = [
            'count' => $user->invoices()->count(),
            'total' => $user->invoices()->sum('total'),
            'vat'   => $user->invoices()->sum('vat_amount'),
        ];

        // VAT per month for the last 6 months (grouped in PHP so it works on MySQL and Postgres)
        $start = now('Asia/Riyadh')->startOfMonth()->subMonths(5);

        $monthly = $user->invoices()
            ->where('issued_at', '>=', $start->copy()->utc())
            ->get(['issued_at', 'vat_amount'])
            ->groupBy(fn ($i) => $i->issued_at->timezone('Asia/Riyadh')->format('Y-m'))
            ->map(fn ($group) => round($group->sum('vat_amount'), 2));

        $labels = [];
        $values = [];
        for ($i = 0; $i < 6; $i++) {
            $key = $start->copy()->addMonths($i)->format('Y-m');
            $labels[] = $key;
            $values[] = $monthly[$key] ?? 0;
        }

        // Searchable, paginated list
        $invoices = $user->invoices()
            ->when($search !== '', function ($query) use ($search) {
                                $query->where(function ($w) use ($search) {
                    $w->whereLike('buyer_name', "%{$search}%")
                      ->orWhereLike('seller_name', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'stats', 'labels', 'values', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'seller_name' => 'required|string|max:100',
            'vat_number' => 'required|digits:15',
            'buyer_name' => 'nullable|string|max:100',
            'items' => 'required|array',
            'items.*.description' => 'nullable|string|max:150',
            'items.*.qty' => 'nullable|numeric|min:0',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);

        $items = collect($data['items'])
            ->filter(fn ($i) => filled($i['description'] ?? null) && (float) ($i['qty'] ?? 0) > 0)
            ->map(fn ($i) => [
                'description' => $i['description'],
                'qty' => (float) $i['qty'],
                'price' => (float) ($i['price'] ?? 0),
            ])
            ->values();

        if ($items->isEmpty()) {
            return back()->withErrors(['items' => __('add_one_item')])->withInput();
        }

        $subtotal = round($items->sum(fn ($i) => $i['qty'] * $i['price']), 2);
        $vat = round($subtotal * 0.15, 2);

        $invoice = $request->user()->invoices()->create([
            'seller_name' => $data['seller_name'],
            'vat_number' => $data['vat_number'],
            'buyer_name' => $data['buyer_name'] ?? null,
            'items' => $items->all(),
            'subtotal' => $subtotal,
            'vat_amount' => $vat,
            'total' => $subtotal + $vat,
            'issued_at' => now(),
        ]);

        return redirect()->route('invoices.show', $invoice);
    }

    public function show(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        $qr = ZatcaQr::generate(
            $invoice->seller_name,
            $invoice->vat_number,
            $invoice->issued_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            number_format($invoice->total, 2, '.', ''),
            number_format($invoice->vat_amount, 2, '.', '')
        );

        return view('invoices.show', compact('invoice', 'qr'));
    }
}