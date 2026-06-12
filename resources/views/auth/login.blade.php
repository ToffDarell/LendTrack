<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ url('/login') }}" class="space-y-5">
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">{{ __('Email Address') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full bg-[#161b22]/50 border border-white/[0.08] text-white rounded-xl focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500 transition-all duration-200 placeholder-slate-500 px-4 py-2.5">
            <x-input-error :messages="$errors->get('email')" class="mt-2 text-red-400" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-medium text-slate-300">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-emerald-400 hover:text-emerald-300 transition-colors" href="{{ route('password.request') }}">
                        {{ __('Forgot password?') }}
                    </a>
                @endif
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="w-full bg-[#161b22]/50 border border-white/[0.08] text-white rounded-xl focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500 transition-all duration-200 placeholder-slate-500 px-4 py-2.5">
            <x-input-error :messages="$errors->get('password')" class="mt-2 text-red-400" />
        </div>

        <!-- reCAPTCHA -->
        <div class="pt-2 flex justify-center">
            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-theme="dark"></div>
        </div>
        <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2 text-center text-red-400" />

        <!-- Remember Me & Submit -->
        <div class="pt-2 flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center group cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember"
                    class="rounded border-white/[0.1] bg-[#161b22] text-emerald-500 shadow-sm focus:ring-emerald-500/50 focus:ring-offset-0 transition-all cursor-pointer">
                <span class="ms-2 text-sm text-slate-400 group-hover:text-slate-300 transition-colors">{{ __('Remember me') }}</span>
            </label>
        </div>

        <button type="submit" class="w-full mt-4 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold py-2.5 px-4 rounded-xl shadow-lg shadow-emerald-500/30 transition-all duration-200 flex justify-center items-center gap-2">
            {{ __('Sign in securely') }}
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
            </svg>
        </button>
    </form>
    
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</x-guest-layout>
