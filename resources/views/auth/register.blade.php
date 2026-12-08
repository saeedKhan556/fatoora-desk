@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <h1 class="text-3xl font-bold mb-6">{{ __('register') }}</h1>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-henna bg-white p-4 text-sm text-henna">
            <ul class="list-disc ps-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4 rounded-lg border border-rule bg-white p-6">
        @csrf
        <label class="block">
            <span class="text-sm font-medium">{{ __('name') }}</span>
            <input name="name" value="{{ old('name') }}" required
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('email') }}</span>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('password') }}</span>
            <input type="password" name="password" required minlength="8"
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('password_confirmation') }}</span>
            <input type="password" name="password_confirmation" required
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>

        <button type="submit" class="w-full rounded-md bg-palm px-6 py-3 font-semibold text-white hover:opacity-90">
            {{ __('register') }}
        </button>
    </form>

    <p class="mt-4 text-sm text-center">
        {{ __('have_account') }}
        <a href="{{ route('login') }}" class="text-palm font-medium hover:underline">{{ __('login') }}</a>
    </p>
</div>
@endsection