<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\ZatcaQr;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function create(Request $request)
    {
        $customers = $request->user()->customers()->orderBy('name')->get(['id', 'name', 'vat_number']);

        return view('invoices.create', compact('customers'));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['paid', 'unpaid'], true)
            ? $request->query('status')
            : null;

        // Summary numbers
        $stats = [
            'count' => $user->invoices()->count(),
            'total' => $user->invoices()->sum('total'),
            'vat' => $user->invoices()->sum('vat_amount'),
            'outstanding' => $user->invoices()->where('status', 'unpaid')->sum('total'),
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

        // Searchable, filterable, paginated list
        $invoices = $user->invoices()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->whereLike('buyer_name', "%{$search}%")
                      ->orWhereLike('seller_name', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'stats', 'labels', 'values', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'seller_name' => 'required|string|max:100',
            'vat_number' => 'required|digits:15',
            // a customer must belong to the logged-in user
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('user_id', $user->id)],
            'buyer_name' => 'nullable|string|max:100',
            'buyer_vat' => 'nullable|digits:15',
            'items' => 'required|array|min:1|max:50',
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

        $customer = filled($data['customer_id'] ?? null)
            ? $user->customers()->find($data['customer_id'])
            : null;

        $subtotal = round($items->sum(fn ($i) => $i['qty'] * $i['price']), 2);
        $vat = round($subtotal * 0.15, 2);

        $invoice = $user->invoices()->create([
            'customer_id' => $customer?->id,
            // snapshot: the invoice keeps these even if the customer changes later
            'buyer_name' => $customer?->name ?? ($data['buyer_name'] ?? null),
            'buyer_vat' => $customer?->vat_number ?? ($data['buyer_vat'] ?? null),
            'seller_name' => $data['seller_name'],
            'vat_number' => $data['vat_number'],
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

    public function markPaid(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        if ($invoice->status !== 'paid') {
            $invoice->update(['status' => 'paid', 'paid_at' => now()]);
        }

        return back();
    }

    public function destroy(Invoice $invoice)
    {
        abort_unless($invoice->user_id === auth()->id(), 404);

        $invoice->delete();

        return redirect()->route('invoices.index');
    }

    public function export(Request $request)
    {
        $invoices = $request->user()->invoices()->latest()->cursor();
        $filename = 'invoices-' . now('Asia/Riyadh')->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads Arabic correctly

            fputcsv($out, ['Number', 'Date', 'Seller', 'Buyer', 'Subtotal', 'VAT', 'Total', 'Status']);

            foreach ($invoices as $i) {
                fputcsv($out, [
                    $i->number,
                    $i->issued_at->timezone('Asia/Riyadh')->format('Y-m-d H:i'),
                    self::csvSafe($i->seller_name),
                    self::csvSafe((string) $i->buyer_name),
                    number_format($i->subtotal, 2, '.', ''),
                    number_format($i->vat_amount, 2, '.', ''),
                    number_format($i->total, 2, '.', ''),
                    $i->status,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stop Excel from running user text as a formula (CSV injection). */
    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}