@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <h1 class="text-3xl font-bold mb-6">{{ __('login') }}</h1>

    <form method="POST" action="{{ route('login') }}" class="space-y-4 rounded-lg border border-rule bg-white p-6">
        @csrf
        @error('email')
            <p class="text-sm text-henna">{{ $message }}</p>
        @enderror

        <label class="block">
            <span class="text-sm font-medium">{{ __('email') }}</span>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="block">
            <span class="text-sm font-medium">{{ __('password') }}</span>
            <input type="password" name="password" required
                   class="mt-1 w-full rounded-md border border-rule px-3 py-2">
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1"> {{ __('remember_me') }}
        </label>

        <button type="submit" class="w-full rounded-md bg-palm px-6 py-3 font-semibold text-white hover:opacity-90">
            {{ __('login') }}
        </button>
    </form>

    <p class="mt-4 text-sm text-center">
        {{ __('no_account') }}
        <a href="{{ route('register') }}" class="text-palm font-medium hover:underline">{{ __('register') }}</a>
    </p>
</div>
@endsection