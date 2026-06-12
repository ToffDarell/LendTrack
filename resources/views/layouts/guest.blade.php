<?php
    $tenantName = \App\Models\Setting::get('business_name', 'LendTrack');
    $logoPath = \App\Models\Setting::get('logo_path', null);
    $logoUrl = filled($logoPath) ? asset(ltrim((string) $logoPath, '/')) : null;
    $faviconUrl = $logoUrl !== null ? $logoUrl.'?v='.rawurlencode((string) $logoPath) : asset('favicon.ico');
?>
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'LendTrack') }} - Login</title>
        <link rel="icon" href="{{ $faviconUrl }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-300 bg-[#060B18] min-h-screen flex items-center justify-center relative overflow-hidden">
        
        <!-- Background Elements -->
        <div class="absolute inset-0 z-0 pointer-events-none">
            <div class="absolute top-0 left-0 w-full h-full bg-[#060B18]"></div>
            <div class="absolute top-[-20%] left-[-10%] w-[50%] h-[50%] rounded-full bg-indigo-600/20 blur-[120px]"></div>
            <div class="absolute bottom-[-20%] right-[-10%] w-[50%] h-[50%] rounded-full bg-emerald-600/20 blur-[120px]"></div>
        </div>

        <div class="relative z-10 w-full max-w-[420px] px-6 py-12">
            <div class="flex flex-col items-center mb-8">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $tenantName }}" class="h-16 w-auto mb-4">
                @else
                    <div class="flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 mb-4 shadow-lg shadow-emerald-500/30">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                @endif
                <h1 class="text-3xl font-bold text-white tracking-tight">{{ $tenantName }}</h1>
                <p class="text-slate-400 mt-2 text-sm text-center">Secure access to your management dashboard</p>
            </div>

            <div class="bg-[#0f1319]/90 backdrop-blur-xl border border-white/[0.08] shadow-2xl rounded-2xl p-8 sm:p-10">
                {{ $slot }}
            </div>
            
            <div class="mt-8 text-center text-xs text-slate-500 font-medium">
                &copy; {{ date('Y') }} {{ $tenantName }}. All rights reserved.
            </div>
        </div>
    </body>
</html>
