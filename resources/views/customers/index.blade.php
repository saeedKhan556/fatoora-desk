@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold">{{ __('customers') }}</h1>
        <a href="{{ route('customers.create') }}" class="btn btn-primary">{{ __('add_customer') }}</a>
    </div>

    @if ($customers->isEmpty())
        <p class="rounded-lg border border-rule bg-white p-6 text-ink/70">{{ __('no_customers') }}</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-rule bg-white">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-rule">
                        <th class="p-3 text-start">{{ __('name') }}</th>
                        <th class="p-3 text-start">{{ __('vat_number') }}</th>
                        <th class="p-3 text-start">{{ __('phone') }}</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        <tr class="border-b border-rule last:border-0">
                            <td class="p-3 font-medium">{{ $customer->name }}</td>
                            <td class="p-3">{{ $customer->vat_number ?: '-' }}</td>
                            <td class="p-3">{{ $customer->phone ?: '-' }}</td>
                            <td class="p-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary !px-4 !py-1.5">{{ __('edit') }}</a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}"
                                          onsubmit="return confirm({{ Js::from(__('confirm_delete_customer')) }})">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger !px-4 !py-1.5">{{ __('delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
</div>
@endsection