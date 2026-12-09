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

        /* ---------- Buttons ---------- */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .55rem;
            padding: .7rem 1.4rem;
            border: 1px solid transparent;
            border-radius: .75rem;
            font-family: inherit;
            font-size: .9rem;
            font-weight: 600;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
            transition: transform .15s ease, box-shadow .15s ease,
                        background-color .15s ease, color .15s ease, border-color .15s ease;
        }
        .btn:hover { transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn:focus-visible { outline: 3px solid rgba(30, 107, 82, .35); outline-offset: 2px; }
        .btn[disabled] { opacity: .5; cursor: not-allowed; transform: none; }
        .btn svg { width: 1.15em; height: 1.15em; flex-shrink: 0; }
        .btn-lg { padding: .95rem 1.9rem; font-size: 1rem; }

        .btn-primary {
            background: linear-gradient(180deg, #268361 0%, #1E6B52 100%);
            color: #fff;
            box-shadow: 0 1px 2px rgba(22, 33, 62, .25), 0 8px 16px -8px rgba(30, 107, 82, .7);
        }
        .btn-primary:hover {
            background: linear-gradient(180deg, #1E6B52 0%, #175741 100%);
            box-shadow: 0 2px 4px rgba(22, 33, 62, .25), 0 12px 22px -8px rgba(30, 107, 82, .8);
        }
        .btn-secondary {
            background: #fff; color: #16213E; border-color: #DDE1E8;
            box-shadow: 0 1px 2px rgba(22, 33, 62, .06);
        }
        .btn-secondary:hover {
            background: #F7F8FA; border-color: rgba(22, 33, 62, .35);
            box-shadow: 0 4px 10px -4px rgba(22, 33, 62, .2);
        }
        .btn-outline { background: #fff; color: #1E6B52; border-color: #1E6B52; }
        .btn-outline:hover {
            background: #1E6B52; color: #fff;
            box-shadow: 0 8px 16px -8px rgba(30, 107, 82, .7);
        }
        .btn-danger { background: #fff; color: #B4442B; border-color: #B4442B; }
        .btn-danger:hover {
            background: #B4442B; color: #fff;
            box-shadow: 0 8px 16px -8px rgba(180, 68, 43, .7);
        }

        /* ---------- Navigation ---------- */
        .site-header {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid #DDE1E8;
            box-shadow: 0 1px 3px rgba(22, 33, 62, .05);
        }
        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .5rem .95rem;
            border: 1px solid transparent;
            border-radius: 9999px;
            background: transparent;
            color: #16213E;
            font-family: inherit;
            font-size: .875rem;
            font-weight: 500;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s ease, color .15s ease, border-color .15s ease;
        }
        .nav-link svg { width: 1.1em; height: 1.1em; flex-shrink: 0; }
        .nav-link:hover { background: #F1F3F7; }
        .nav-link:focus-visible { outline: 3px solid rgba(30, 107, 82, .35); outline-offset: 2px; }
        .nav-link.is-active { background: #E6F0EB; color: #1E6B52; font-weight: 600; }
        .nav-link.nav-lang { border-color: #DDE1E8; color: #1E6B52; font-weight: 600; }
        .nav-link.nav-lang:hover { background: #E6F0EB; border-color: #1E6B52; }
        .nav-link.nav-logout:hover { background: #F8E9E5; color: #B4442B; }

        /* ---------- Printing: only the invoice, no site chrome ---------- */
        @media print {
            @page { margin: 12mm; }
            .site-header, .site-footer, .print\:hidden { display: none !important; }
            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            main > div { padding-top: 0 !important; padding-bottom: 0 !important; }
        }
    </style>
</head>
<body class="font-sans antialiased min-h-screen flex flex-col">

    <header class="site-header">
        <div class="mx-auto max-w-6xl px-4 py-3 flex flex-wrap items-center gap-3">
            <a href="{{ route('home') }}" class="font-bold text-lg text-ink">{{ __('app_name') }}</a>

            <nav class="ms-auto flex flex-wrap items-center gap-1.5">

                <a href="{{ route('verify') }}" class="nav-link {{ request()->routeIs('verify') ? 'is-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>
                    {{ __('verify_qr') }}
                </a>

                @auth
                    <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                        {{ __('my_invoices') }}
                    </a>

                    <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        {{ __('customers') }}
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link nav-logout">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
                            {{ __('logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/></svg>
                        {{ __('login') }}
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-primary" style="padding:.6rem 1.15rem; border-radius:9999px;">
                        {{ __('register') }}
                    </a>
                @endauth

                <a href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" class="nav-link nav-lang">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    {{ __('language') }}
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="site-footer border-t border-rule bg-white">
        <div class="mx-auto max-w-6xl px-4 py-6 text-sm text-ink/70 text-center">
            Build and Design with ❤️ By Engr. Saeed Khan · saeedkhan124658@gmail.com . 0580192559
        </div>
    </footer>

</body>
</html>