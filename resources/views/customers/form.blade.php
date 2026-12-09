@extends('layouts.app')

@section('content')
@php $editing = $customer->exists; @endphp

<div class="mx-auto max-w-xl px-4 py-12">
    <h1 class="text-3xl font-bold mb-6">{{ $editing ? __('edit_customer') : __('add_customer') }}</h1>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-henna bg-white p-4 text-sm text-henna">
            <ul class="list-disc ps-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}"
          class="space-y-4 rounded-lg border border-rule bg-white p-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <label class="block">
            <span class="text-sm font-medium">{{ __('name') }}</span>
            <input name="name" value="{{ old('name', $customer->name) }}" required maxlength="100"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('vat_number') }}</span>
            <input name="vat_number" value="{{ old('vat_number', $customer->vat_number) }}" maxlength="15" inputmode="numeric"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('phone') }}</span>
            <input name="phone" value="{{ old('phone', $customer->phone) }}" maxlength="30"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('email') }}</span>
            <input type="email" name="email" value="{{ old('email', $customer->email) }}" maxlength="150"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('address') }}</span>
            <input name="address" value="{{ old('address', $customer->address) }}" maxlength="255"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primary">{{ __('save') }}</button>
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">{{ __('cancel') }}</a>
        </div>
    </form>
</div>
@endsection