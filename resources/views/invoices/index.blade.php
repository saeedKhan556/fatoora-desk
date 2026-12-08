@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold">{{ __('my_invoices') }}</h1>
        <a href="{{ route('invoices.create') }}"
           class="rounded-md bg-palm px-5 py-2 font-semibold text-white hover:opacity-90">{{ __('create_invoice') }}</a>
    </div>

    {{-- Summary strip --}}
    <dl class="grid grid-cols-3 divide-x divide-rule rtl:divide-x-reverse rounded-lg border border-rule border-t-4 border-t-sand bg-white">
        <div class="p-4">
            <dt class="text-sm text-ink/70">{{ __('invoices_count') }}</dt>
            <dd class="mt-1 text-2xl font-bold">{{ $stats['count'] }}</dd>
        </div>
        <div class="p-4">
            <dt class="text-sm text-ink/70">{{ __('total_billed') }}</dt>
            <dd class="mt-1 text-2xl font-bold">{{ number_format($stats['total'], 2) }} <span class="text-sm font-medium">{{ __('sar') }}</span></dd>
        </div>
        <div class="p-4">
            <dt class="text-sm text-ink/70">{{ __('vat_collected') }}</dt>
            <dd class="mt-1 text-2xl font-bold">{{ number_format($stats['vat'], 2) }} <span class="text-sm font-medium">{{ __('sar') }}</span></dd>
        </div>
    </dl>

    {{-- Monthly VAT chart --}}
    <div class="mt-6 rounded-lg border border-rule bg-white p-5">
        <h2 class="font-semibold mb-3">{{ __('monthly_vat') }}</h2>
        <div class="h-64"><canvas id="vatChart"></canvas></div>
    </div>

    {{-- Search --}}
    <form method="GET" action="{{ route('invoices.index') }}" class="mt-6 flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('search_placeholder') }}"
               class="flex-1 rounded-md border border-rule bg-white px-3 py-2">
        <button type="submit" class="rounded-md border border-rule bg-white px-5 py-2 font-semibold">{{ __('search') }}</button>
    </form>

    {{-- List --}}
    <div class="mt-4">
        @if ($invoices->isEmpty())
            <p class="rounded-lg border border-rule bg-white p-6 text-ink/70">
                {{ $search !== '' ? __('no_results') : __('no_invoices') }}
            </p>
        @else
            <div class="overflow-x-auto rounded-lg border border-rule bg-white">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-rule">
                            <th class="p-3 text-start">{{ __('number') }}</th>
                            <th class="p-3 text-start">{{ __('buyer_name') }}</th>
                            <th class="p-3 text-start">{{ __('date') }}</th>
                            <th class="p-3 text-end">{{ __('total') }}</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr class="border-b border-rule last:border-0">
                                <td class="p-3">{{ $invoice->number }}</td>
                                <td class="p-3">{{ $invoice->buyer_name ?: '-' }}</td>
                                <td class="p-3">{{ $invoice->issued_at->timezone('Asia/Riyadh')->format('Y-m-d') }}</td>
                                <td class="p-3 text-end">{{ number_format($invoice->total, 2) }} {{ __('sar') }}</td>
                                <td class="p-3 text-end">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="text-palm font-medium hover:underline">{{ __('view') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
    new Chart(document.getElementById('vatChart'), {
        type: 'bar',
        data: {
            labels: @json($labels),
            datasets: [{
                data: @json($values),
                backgroundColor: '#1E6B52',
                borderRadius: 4,
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endsection