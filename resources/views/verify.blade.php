@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-12">
    <h1 class="text-3xl font-bold">{{ __('verify_qr') }}</h1>
    <p class="mt-2 text-sm text-ink/70">{{ __('verify_hint') }}</p>

    <form method="GET" action="{{ route('verify') }}" class="mt-6 space-y-3">
        <label class="block">
            <span class="text-sm font-medium">{{ __('qr_text') }}</span>
            <textarea name="code" rows="4" dir="ltr"
                      class="mt-1 w-full rounded-md border border-rule bg-white px-3 py-2 font-mono text-xs">{{ $code }}</textarea>
        </label>
        <button type="submit" class="rounded-md bg-palm px-6 py-2 font-semibold text-white hover:opacity-90">
            {{ __('decode') }}
        </button>
    </form>

    @if ($invalid)
        <p class="mt-6 rounded-md border border-henna bg-white p-4 text-sm text-henna">{{ __('invalid_qr') }}</p>
    @endif

    @if ($fields)
        @php
            $labels = [
                1 => __('seller_name'),
                2 => __('vat_number'),
                3 => __('timestamp'),
                4 => __('total'),
                5 => __('vat_amount_label'),
            ];
        @endphp

        <dl class="mt-6 divide-y divide-rule rounded-lg border border-rule border-t-4 border-t-sand bg-white">
            @foreach ($fields as $tag => $value)
                <div class="flex flex-wrap justify-between gap-2 p-4">
                    <dt class="text-sm text-ink/70">{{ $labels[$tag] ?? __('unknown_field').' ('.$tag.')' }}</dt>
                    <dd class="font-semibold break-all">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($vatOk === true)
            <p class="mt-4 rounded-md border border-palm bg-white p-4 text-sm text-palm">{{ __('vat_check_ok') }}</p>
        @elseif ($vatOk === false)
            <p class="mt-4 rounded-md border border-henna bg-white p-4 text-sm text-henna">{{ __('vat_check_bad') }}</p>
        @endif
    @endif
</div>
@endsection