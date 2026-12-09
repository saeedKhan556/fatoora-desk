@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12">
    <div class="rounded-lg border border-rule border-t-4 border-t-sand bg-white p-8">

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">{{ __('invoice') }}</h1>
                <p class="text-sm text-ink/70 mt-1">{{ $invoice->number }}</p>
                <p class="mt-2 inline-block rounded-full border px-3 py-0.5 text-xs font-semibold {{ $invoice->status === 'paid' ? 'border-palm text-palm' : 'border-henna text-henna' }}">
                    {{ $invoice->status === 'paid' ? __('paid') : __('unpaid') }}
                </p>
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
                    @if ($invoice->buyer_vat)
                        <p class="text-ink/70">{{ __('vat_number') }}: {{ $invoice->buyer_vat }}</p>
                    @endif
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

    {{-- Buttons: every form below is separate and closed. Never put one form inside another. --}}
    <div class="mt-6 flex flex-wrap gap-3 print:hidden">

        <button type="button" onclick="window.print()" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            {{ __('print') }}
        </button>

        <a href="{{ route('invoices.create') }}" class="btn btn-secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('new_invoice') }}
        </a>

        <a href="{{ route('verify', ['code' => $qr]) }}" class="btn btn-secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
            {{ __('verify_qr') }}
        </a>

        @if ($invoice->status !== 'paid')
            <form method="POST" action="{{ route('invoices.paid', $invoice) }}">
                @csrf
                <button type="submit" class="btn btn-outline">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                    {{ __('mark_paid') }}
                </button>
            </form>
        @endif

        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}"
              onsubmit="return confirm({{ Js::from(__('confirm_delete')) }})">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                {{ __('delete') }}
            </button>
        </form>
    </div>
</div>
@endsection