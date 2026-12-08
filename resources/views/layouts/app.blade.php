<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
        <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"IBM Plex Sans Arabic"', 'system-ui', 'sans-serif'] },
                    colors: {
                        paper: '#F7F8FA', ink: '#16213E', palm: '#1E6B52',
                        sand: '#D9C7A0', rule: '#DDE1E8', henna: '#B4442B'
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #F7F8FA; color: #16213E; }
        :focus-visible { outline: 2px solid #1E6B52; outline-offset: 2px; }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex flex-col">

        <header class="border-b border-rule bg-white">
        <div class="mx-auto max-w-6xl px-4 h-16 flex items-center gap-4">
            <a href="{{ route('home') }}" class="font-bold text-lg text-ink">{{ __('app_name') }}</a>

            <nav class="ms-auto flex items-center gap-4 text-sm font-medium">
                @auth
                    <a href="{{ route('invoices.index') }}" class="hover:underline">{{ __('my_invoices') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:underline">{{ __('logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">{{ __('login') }}</a>
                    <a href="{{ route('register') }}" class="hover:underline">{{ __('register') }}</a>
                @endauth

                                <a href="{{ route('verify') }}" class="hover:underline">{{ __('verify_qr') }}</a>
                <a href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}"
                   class="text-palm hover:underline">{{ __('language') }}</a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-rule bg-white">
        <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-ink/70 text-center">
            Build and Design with ❤️ By Engr. Saeed Khan · saeedkhan124658@gmail.com . 0580192559
        </div>
    </footer>

</body>
</html>