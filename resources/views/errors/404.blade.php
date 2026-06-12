@php
    $businessName = \App\Models\Setting::get('business_name', 'LendTrack');

    try {
        $logoPath = \App\Models\Setting::get('logo_path');
        $faviconUrl = filled($logoPath)
            ? asset(ltrim((string) $logoPath, '/')).'?v='.rawurlencode((string) $logoPath)
            : asset('favicon.ico');
    } catch (\Throwable $e) {
        $faviconUrl = asset('favicon.ico');
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Not Found | {{ $businessName }}</title>
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        heading: ['"Plus Jakarta Sans"', 'sans-serif'],
                        sans: ['Inter', 'sans-serif'],
                    },
                },
            },
        };
    </script>

    @vite(['resources/css/paymonitor.css'])
</head>
<body class="min-h-screen antialiased">
    <div class="grid min-h-screen md:grid-cols-[1.08fr_0.92fr]">
        <aside class="relative hidden overflow-hidden border-r border-white/5 bg-[#0A1628] md:flex">
            <div class="pm-auth-grid absolute inset-0 opacity-60"></div>
            <div class="pm-orb pm-orb--emerald" style="width:500px;height:500px;top:-10%;left:-5%"></div>
            <div class="pm-orb pm-orb--amber" style="width:400px;height:400px;bottom:10%;right:-10%;animation-delay:-7s"></div>

            <div class="relative flex min-h-screen w-full flex-col justify-between px-10 py-10 lg:px-14">
                <div></div>

                <div class="mx-auto max-w-md">
                    <div class="mb-6 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 shadow-lg shadow-emerald-500/20">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <span class="font-heading text-2xl font-extrabold tracking-tight text-white">{{ $businessName }}</span>
                    </div>
                    <p class="font-heading text-3xl font-bold leading-tight tracking-tight text-white lg:text-4xl">
                        Page Not Found
                    </p>
                    <p class="mt-4 max-w-sm text-base leading-7 text-slate-400">
                        The page you are looking for may have been moved, deleted, or may never have existed.
                    </p>
                </div>

                <div class="text-sm text-slate-600">
                    &copy; {{ date('Y') }} {{ $businessName }}
                </div>
            </div>
        </aside>

        <main class="flex min-h-screen items-center justify-center bg-slate-950 px-6 py-10 md:px-10">
            <div class="w-full max-w-lg rounded-3xl border border-white/10 bg-white/5 p-8 text-center text-white shadow-2xl backdrop-blur">
                <p class="text-sm uppercase tracking-[0.35em] text-emerald-300">404 Not Found</p>
                <h1 class="mt-3 text-3xl font-bold">We could not find that page</h1>
                <p class="mt-3 text-sm leading-7 text-slate-300">The page may have moved, been deleted, or never existed.</p>
                <div class="mt-8 flex justify-center gap-3">
                    <a href="{{ url('/dashboard') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Go to dashboard</a>
                    <a href="{{ url()->previous() }}" class="rounded-lg border border-white/15 px-4 py-2 text-sm font-semibold text-white/80 hover:bg-white/5">Go back</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
