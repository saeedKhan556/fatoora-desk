@extends('layouts.app')

@section('content')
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
            <label class="block md:col-span-2">
                <span class="text-sm font-medium">{{ __('buyer_name') }}</span>
                <input name="buyer_name" value="{{ old('buyer_name') }}"
                       class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2">
            </label>
        </div>

        <div>
            <h2 class="font-semibold mb-2">{{ __('items') }}</h2>
            <div class="space-y-2">
                @for ($i = 0; $i < 3; $i++)
                    <div class="grid grid-cols-12 gap-2">
                        <input name="items[{{ $i }}][description]" value="{{ old("items.$i.description") }}"
                               placeholder="{{ __('item_description') }}"
                               class="col-span-6 rounded-md border border-rule bg-white px-3 py-2">
                        <input name="items[{{ $i }}][qty]" value="{{ old("items.$i.qty") }}" type="number" step="0.01" min="0"
                               placeholder="{{ __('qty') }}"
                               class="col-span-2 rounded-md border border-rule bg-white px-3 py-2">
                        <input name="items[{{ $i }}][price]" value="{{ old("items.$i.price") }}" type="number" step="0.01" min="0"
                               placeholder="{{ __('unit_price') }}"
                               class="col-span-4 rounded-md border border-rule bg-white px-3 py-2">
                    </div>
                @endfor
            </div>
        </div>

        <button type="submit" class="rounded-md bg-palm px-6 py-3 font-semibold text-white hover:opacity-90">
            {{ __('save_invoice') }}
        </button>
    </form>
</div>
@endsection