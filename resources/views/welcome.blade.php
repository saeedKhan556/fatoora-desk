@extends('layouts.app')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-14 grid gap-10 lg:grid-cols-2 lg:items-center">

    {{-- Left: message + live inputs --}}
    <div>
        <h1 class="text-4xl md:text-5xl font-bold leading-tight">
            {{ __('tagline') }}
        </h1>

        <div class="mt-8 rounded-lg border border-rule bg-white p-5">
            <h2 class="font-semibold">{{ __('try_live') }}</h2>
            <p class="text-sm text-ink/70 mt-1">{{ __('live_hint') }}</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <label class="block sm:col-span-2">
                    <span class="text-sm font-medium">{{ __('seller_name') }}</span>
                    <input id="seller" value="{{ __('sample_seller') }}" maxlength="100"
                           class="mt-1 w-full rounded-md border border-rule px-3 py-2">
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-medium">{{ __('vat_number') }}</span>
                    <input id="vat" value="300000000000003" maxlength="15" inputmode="numeric"
                           class="mt-1 w-full rounded-md border border-rule px-3 py-2">
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-medium">{{ __('item_description') }}</span>
                    <input id="desc" value="{{ __('sample_item') }}" maxlength="80"
                           class="mt-1 w-full rounded-md border border-rule px-3 py-2">
                </label>
                <label class="block">
                    <span class="text-sm font-medium">{{ __('qty') }}</span>
                    <input id="qty" type="number" min="0" step="1" value="5"
                           class="mt-1 w-full rounded-md border border-rule px-3 py-2">
                </label>
                <label class="block">
                    <span class="text-sm font-medium">{{ __('unit_price') }}</span>
                    <input id="price" type="number" min="0" step="0.01" value="500"
                           class="mt-1 w-full rounded-md border border-rule px-3 py-2">
                </label>
            </div>
        </div>

        <a href="{{ route('invoices.create') }}"
           class="mt-6 inline-block rounded-md bg-palm px-6 py-3 font-semibold text-white hover:opacity-90">
            {{ __('create_invoice') }}
        </a>
    </div>

    {{-- Right: live invoice preview --}}
    <div class="rounded-lg border border-rule border-t-4 border-t-sand bg-white p-6 shadow-sm">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-lg font-bold">{{ __('invoice') }}</p>
                <p id="pv-seller" class="mt-3 font-semibold break-words"></p>
                <p class="text-sm text-ink/70">{{ __('vat_number') }}: <span id="pv-vat"></span></p>
            </div>
            <div id="qr" class="shrink-0 rounded-md border border-rule bg-white p-2"></div>
        </div>

        <table class="mt-6 w-full text-sm">
            <thead>
                <tr class="border-b border-rule">
                    <th class="py-2 text-start">{{ __('item_description') }}</th>
                    <th class="py-2 text-start">{{ __('qty') }}</th>
                    <th class="py-2 text-end">{{ __('amount') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-rule">
                    <td id="pv-desc" class="py-2"></td>
                    <td id="pv-qty" class="py-2"></td>
                    <td id="pv-line" class="py-2 text-end"></td>
                </tr>
            </tbody>
        </table>

        <dl class="mt-5 ms-auto max-w-xs space-y-1 text-sm">
            <div class="flex justify-between"><dt>{{ __('subtotal') }}</dt><dd id="pv-sub"></dd></div>
            <div class="flex justify-between"><dt>{{ __('vat_15') }}</dt><dd id="pv-vatamt"></dd></div>
            <div class="flex justify-between border-t border-rule pt-2 text-base font-bold">
                <dt>{{ __('total') }}</dt>
                <dd><span id="pv-total"></span> {{ __('sar') }}</dd>
            </div>
        </dl>
    </div>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    const $ = (id) => document.getElementById(id);
    const encoder = new TextEncoder();

    // One TLV field = [tag byte, length byte, ...value bytes]
    function tlv(tag, value) {
        const bytes = encoder.encode(value);   // UTF-8 BYTES, so Arabic is counted correctly
        return [tag, bytes.length, ...bytes];
    }

    function zatcaQr(seller, vat, timestamp, total, vatAmount) {
        const bytes = [
            ...tlv(1, seller), ...tlv(2, vat), ...tlv(3, timestamp),
            ...tlv(4, total), ...tlv(5, vatAmount),
        ];
        let binary = '';
        bytes.forEach((b) => { binary += String.fromCharCode(b); });
        return btoa(binary);                   // base64
    }

    const issuedAt = new Date().toISOString().replace(/\.\d{3}Z$/, 'Z');
    const qr = new QRCode($('qr'), {
        width: 132, height: 132, correctLevel: QRCode.CorrectLevel.M,
    });

    function render() {
        const seller = $('seller').value.trim() || '-';
        const vat = $('vat').value.trim();
        const desc = $('desc').value.trim() || '-';
        const qty = Math.max(0, parseFloat($('qty').value) || 0);
        const price = Math.max(0, parseFloat($('price').value) || 0);

        const subtotal = Math.round(qty * price * 100) / 100;
        const vatAmount = Math.round(subtotal * 15) / 100;
        const total = subtotal + vatAmount;
        const fmt = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        $('pv-seller').textContent = seller;
        $('pv-vat').textContent = vat;
        $('pv-desc').textContent = desc;
        $('pv-qty').textContent = qty;
        $('pv-line').textContent = fmt(subtotal);
        $('pv-sub').textContent = fmt(subtotal);
        $('pv-vatamt').textContent = fmt(vatAmount);
        $('pv-total').textContent = fmt(total);

        qr.makeCode(zatcaQr(seller, vat, issuedAt, total.toFixed(2), vatAmount.toFixed(2)));
    }

    ['seller', 'vat', 'desc', 'qty', 'price'].forEach((id) => $(id).addEventListener('input', render));
    render();
</script>
@endsection