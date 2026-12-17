<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — {{ config('retailnexa.brand.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-6">
        <div class="text-center space-y-2">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500 text-slate-950 font-black shadow-lg">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M5 7l1.5 11.5A2 2 0 008.5 20h7a2 2 0 002-1.5L19 7M9 11v4m6-4v4"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-white">{{ config('retailnexa.brand.name') }}</h1>
            <p class="text-sm text-slate-400">POS, Inventory &amp; Multi-Branch Management Prototype</p>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl space-y-5">
            @if ($errors->any())
                <div class="rounded-lg bg-rose-950/60 border border-rose-800 px-4 py-3 text-sm text-rose-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" id="login-form">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-300 mb-1.5">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                           placeholder="you@store.com">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-300 mb-1.5">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           class="w-full rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                           placeholder="Enter your password">
                </div>

                <div class="flex items-center justify-between text-xs text-slate-400">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-700 bg-slate-950 text-emerald-500 focus:ring-emerald-500">
                        <span>Keep me signed in</span>
                    </label>
                    <span>Self-hosted RBAC</span>
                </div>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm transition cursor-pointer">
                    Sign In to Workspace
                </button>
            </form>

            @if(config('retailnexa.demo_mode'))
                <div class="pt-4 border-t border-slate-800 space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold text-amber-300">Prototype Demo Accounts</span>
                        <span class="text-slate-500 font-mono">Pass: RetailNexa@2026</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        @foreach([
                            ['label' => 'Owner (All Branches)', 'email' => 'owner@retailnexa.demo'],
                            ['label' => 'Branch Manager (GJ)', 'email' => 'manager@retailnexa.demo'],
                            ['label' => 'POS Cashier (GJ)', 'email' => 'cashier@retailnexa.demo'],
                            ['label' => 'Stock Clerk (GJ)', 'email' => 'clerk@retailnexa.demo'],
                            ['label' => 'Accountant (Read-Only)', 'email' => 'accountant@retailnexa.demo'],
                        ] as $demo)
                            <button type="button"
                                    onclick="document.getElementById('email').value='{{ $demo['email'] }}';document.getElementById('password').value='RetailNexa@2026';"
                                    class="text-left px-2.5 py-2 rounded-lg bg-slate-950 hover:bg-slate-800 border border-slate-800 text-slate-300 transition cursor-pointer">
                                <div class="font-medium text-white truncate">{{ $demo['label'] }}</div>
                                <div class="text-[11px] text-slate-400 truncate">{{ $demo['email'] }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <p class="text-center text-xs text-slate-500">
            {{ config('retailnexa.brand.full_title') }} &middot; Option A Validation Prototype
        </p>
    </div>
</body>
</html>
