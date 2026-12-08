@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12">
    <div class="rounded-lg border border-rule border-t-4 border-t-sand bg-white p-8">

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">{{ __('invoice') }}</h1>
                <p class="text-sm text-ink/70 mt-1">{{ $invoice->number }}</p>
                <p class="text-sm text-ink/70">
                    {{ __('issued_at') }}: {{ $invoice->issued_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}
                </p>
            </div>
            <div class="rounded-md border border-rule p-2">
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(130)->generate($qr) !!}
            </div>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-2 text-sm">
            <div>
                <p class="font-semibold">{{ $invoice->seller_name }}</p>
                <p class="text-ink/70">{{ __('vat_number') }}: {{ $invoice->vat_number }}</p>
            </div>
            @if ($invoice->buyer_name)
                <div>
                    <p class="text-ink/70">{{ __('buyer_name') }}</p>
                    <p class="font-semibold">{{ $invoice->buyer_name }}</p>
                </div>
            @endif
        </div>

        <div class="mt-8 overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-rule text-start">
                        <th class="py-2 text-start">{{ __('item_description') }}</th>
                        <th class="py-2 text-start">{{ __('qty') }}</th>
                        <th class="py-2 text-start">{{ __('unit_price') }}</th>
                        <th class="py-2 text-end">{{ __('amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr class="border-b border-rule">
                            <td class="py-2">{{ $item['description'] }}</td>
                            <td class="py-2">{{ $item['qty'] }}</td>
                            <td class="py-2">{{ number_format($item['price'], 2) }}</td>
                            <td class="py-2 text-end">{{ number_format($item['qty'] * $item['price'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <dl class="mt-6 ms-auto max-w-xs space-y-1 text-sm">
            <div class="flex justify-between"><dt>{{ __('subtotal') }}</dt><dd>{{ number_format($invoice->subtotal, 2) }}</dd></div>
            <div class="flex justify-between"><dt>{{ __('vat_15') }}</dt><dd>{{ number_format($invoice->vat_amount, 2) }}</dd></div>
            <div class="flex justify-between border-t border-rule pt-2 text-base font-bold">
                <dt>{{ __('total') }}</dt><dd>{{ number_format($invoice->total, 2) }} {{ __('sar') }}</dd>
            </div>
        </dl>
                <p class="mt-4 text-sm">
            <span class="text-ink/70">{{ __('amount_in_words') }}:</span>
            <span dir="rtl" class="font-medium">{{ $invoice->total_in_words }}</span>
        </p>
    </div>


    <div class="mt-6 flex gap-3 print:hidden">
        <button onclick="window.print()" class="rounded-md bg-palm px-5 py-2 font-semibold text-white hover:opacity-90">{{ __('print') }}</button>
        <a href="{{ route('invoices.create') }}" class="rounded-md border border-rule bg-white px-5 py-2 font-semibold">{{ __('new_invoice') }}</a>
                <a href="{{ route('verify', ['code' => $qr]) }}" class="rounded-md border border-rule bg-white px-5 py-2 font-semibold">{{ __('verify_qr') }}</a>
    </div>
</div>
@endsection