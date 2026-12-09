@extends('layouts.app')

@section('content')
@php
    $oldItems = array_values(old('items', []));
    if (count($oldItems) === 0) {
        $oldItems = [[]];
    }

    $jsText = [
        'desc' => __('item_description'),
        'qty' => __('qty'),
        'price' => __('unit_price'),
        'remove' => __('remove_item'),
    ];
@endphp

<div class="mx-auto max-w-3xl px-4 py-12">
    <h1 class="text-3xl font-bold mb-8">{{ __('create_invoice') }}</h1>

    @if ($errors->any())
        <div class="mb-6 rounded-md border border-henna bg-white p-4 text-henna text-sm">
            <ul class="list-disc ps-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('invoices.store') }}" class="space-y-6">
        @csrf

        <div class="grid gap-4 md:grid-cols-2">
            <label class="block">
                <span class="text-sm font-medium">{{ __('seller_name') }}</span>
                <input name="seller_name" value="{{ old('seller_name') }}" required
                       class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2">
            </label>
            <label class="block">
                <span class="text-sm font-medium">{{ __('vat_number') }}</span>
                <input name="vat_number" value="{{ old('vat_number') }}" required inputmode="numeric" maxlength="15"
                       placeholder="300000000000003"
                       class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2">
            </label>

            @if ($customers->isNotEmpty())
                <label class="block md:col-span-2">
                    <span class="text-sm font-medium">{{ __('choose_customer') }}</span>
                    <select name="customer_id" id="customer"
                            class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2">
                        <option value="">{{ __('new_buyer') }}</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}"
                                    data-name="{{ $c->name }}"
                                    data-vat="{{ $c->vat_number }}"
                                    @selected((string) old('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </label>
            @endif

            <label class="block">
                <span class="text-sm font-medium">{{ __('buyer_name') }}</span>
                <input name="buyer_name" id="buyer_name" value="{{ old('buyer_name') }}" maxlength="100"
                       class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2 read-only:bg-paper">
            </label>
            <label class="block">
                <span class="text-sm font-medium">{{ __('buyer_vat') }}</span>
                <input name="buyer_vat" id="buyer_vat" value="{{ old('buyer_vat') }}" maxlength="15" inputmode="numeric"
                       class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2 read-only:bg-paper">
            </label>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between">
                <h2 class="font-semibold">{{ __('items') }}</h2>
                <button type="button" id="add-item" class="btn btn-outline !py-2">
                    + {{ __('add_item') }}
                </button>
            </div>
            <div id="items" class="space-y-2"></div>
        </div>

        <dl class="ms-auto max-w-xs space-y-1 rounded-lg border border-rule bg-white p-4 text-sm">
            <div class="flex justify-between"><dt>{{ __('subtotal') }}</dt><dd id="t-sub">0.00</dd></div>
            <div class="flex justify-between"><dt>{{ __('vat_15') }}</dt><dd id="t-vat">0.00</dd></div>
            <div class="flex justify-between border-t border-rule pt-2 text-base font-bold">
                <dt>{{ __('total') }}</dt><dd><span id="t-total">0.00</span> {{ __('sar') }}</dd>
            </div>
        </dl>

        <button type="submit" class="btn btn-primary btn-lg">
            {{ __('save_invoice') }}
        </button>
    </form>
</div>

<script>
    const T = @json($jsText);

    const rows = document.getElementById('items');
    let index = 0;
    const fmt = (n) => n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // ---- Customer picker: fills the buyer fields and locks them ----
    const customer = document.getElementById('customer');
    const buyerName = document.getElementById('buyer_name');
    const buyerVat = document.getElementById('buyer_vat');

    function applyCustomer() {
        if (!customer) return;
        const opt = customer.selectedOptions[0];
        const chosen = customer.value !== '';
        if (chosen) {
            buyerName.value = opt.dataset.name || '';
            buyerVat.value = opt.dataset.vat || '';
        }
        buyerName.readOnly = chosen;
        buyerVat.readOnly = chosen;
    }
    if (customer) {
        customer.addEventListener('change', applyCustomer);
        applyCustomer();
    }

    // ---- Item rows ----
    function field(name, cls, placeholder, value, numeric) {
        const el = document.createElement('input');
        el.name = name;
        el.className = cls + ' rounded-md border border-rule bg-white px-3 py-2';
        el.placeholder = placeholder;
        el.value = value ?? '';
        if (numeric) { el.type = 'number'; el.step = '0.01'; el.min = '0'; }
        else { el.maxLength = 150; }
        return el;
    }

    function addRow(data = {}) {
        const i = index++;
        const row = document.createElement('div');
        row.className = 'grid grid-cols-12 gap-2';

        const del = document.createElement('button');
        del.type = 'button';
        del.textContent = '✕';
        del.title = T.remove;
        del.setAttribute('aria-label', T.remove);
        del.className = 'col-span-2 btn btn-danger px-2';
        del.addEventListener('click', () => {
            row.remove();
            if (rows.children.length === 0) addRow();
            recalc();
        });

        row.append(
            field(`items[${i}][description]`, 'col-span-5', T.desc, data.description, false),
            field(`items[${i}][qty]`, 'col-span-2', T.qty, data.qty, true),
            field(`items[${i}][price]`, 'col-span-3', T.price, data.price, true),
            del
        );
        rows.append(row);
    }

    function recalc() {
        let subtotal = 0;
        rows.querySelectorAll(':scope > div').forEach((r) => {
            const qty = parseFloat(r.querySelector('[name$="[qty]"]').value) || 0;
            const price = parseFloat(r.querySelector('[name$="[price]"]').value) || 0;
            subtotal += qty * price;
        });
        subtotal = Math.round(subtotal * 100) / 100;
        const vat = Math.round(subtotal * 15) / 100;

        document.getElementById('t-sub').textContent = fmt(subtotal);
        document.getElementById('t-vat').textContent = fmt(vat);
        document.getElementById('t-total').textContent = fmt(subtotal + vat);
    }

    rows.addEventListener('input', recalc);
    document.getElementById('add-item').addEventListener('click', () => addRow());

    @json($oldItems).forEach((d) => addRow(d));
    recalc();
</script>
@endsection