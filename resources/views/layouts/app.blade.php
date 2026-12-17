<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('retailnexa.brand.name') }}</title>
    <script>
        if (localStorage.getItem('retailnexa_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
@php
    $user = auth()->user();
    $branchContext = app(\App\Support\BranchContext::class);
    $accessibleBranches = $user ? $branchContext->accessibleBranches($user) : collect();
    $currentSelection = $user ? $branchContext->currentSelection($user) : 'none';
    $activeBranch = $user ? $branchContext->activeBranch($user) : null;
    $activeShift = $activeBranch ? app(\App\Services\Payments\ShiftService::class)->activeShiftForBranch($activeBranch->id) : null;
@endphp

<div x-data="{ mobileMenu: false }" class="min-h-screen flex flex-col lg:flex-row">
    <!-- Mobile Backdrop -->
    <div x-show="mobileMenu" x-transition.opacity @click="mobileMenu = false"
         class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-xs lg:hidden" style="display: none;"></div>

    <!-- Sidebar -->
    <aside :class="mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="no-print fixed inset-y-0 left-0 z-40 w-64 shrink-0 bg-slate-900 text-slate-100 flex flex-col transition-transform duration-200 lg:static lg:min-h-screen border-r border-slate-800">
        <!-- Brand Header -->
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 text-slate-950 font-black shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M5 7l1.5 11.5A2 2 0 008.5 20h7a2 2 0 002-1.5L19 7M9 11v4m6-4v4"/>
                    </svg>
                </span>
                <div>
                    <div class="text-base font-bold tracking-tight text-white">{{ config('retailnexa.brand.name') }}</div>
                    <div class="text-[11px] text-emerald-400 font-medium">POS &amp; Inventory Prototype</div>
                </div>
            </a>
            <button type="button" @click="mobileMenu = false" class="lg:hidden p-1.5 text-slate-400 hover:text-white" aria-label="Close sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
            @can('dashboard.view')
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </a>
            @endcan

            @can('pos.sell')
            <a href="{{ route('pos.terminal') }}"
               class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('pos.*') ? 'bg-emerald-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>POS Terminal</span>
                </span>
                <span class="text-[10px] px-1.5 py-0.5 rounded {{ request()->routeIs('pos.*') ? 'bg-slate-900/20 text-slate-950' : 'bg-emerald-500/20 text-emerald-300' }}">F1</span>
            </a>
            @endcan

            @can('products.view')
            <a href="{{ route('products.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('products.*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Products &amp; Barcodes</span>
            </a>
            @endcan

            @can('inventory.view')
            <a href="{{ route('inventory.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('inventory.*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Inventory &amp; Ledger</span>
            </a>
            @endcan

            @can('sales.view')
            <a href="{{ route('sales.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('sales.*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                <span>Sales &amp; Invoices</span>
            </a>
            @endcan

            @can('reports.view')
            <a href="{{ route('reports.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('reports.*') ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>Reports &amp; Exports</span>
            </a>
            @endcan
        </nav>

        <!-- Sidebar Bottom Info -->
        <div class="p-4 border-t border-slate-800 space-y-3 text-xs">
            <div class="rounded-lg bg-slate-800/80 p-3 border border-slate-700/60">
                <div class="text-slate-400 uppercase tracking-wider text-[10px] font-semibold">Validation Stage</div>
                <div class="mt-1 font-medium text-amber-300">Option A Clickable Prototype</div>
                <div class="mt-0.5 text-slate-400">{{ config('retailnexa.brand.vendor') }}</div>
            </div>
            <div class="flex items-center justify-between text-slate-400">
                <span>{{ $user?->name }}</span>
                <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 uppercase text-[10px]">
                    {{ $user?->roles->pluck('slug')->first() ?? 'user' }}
                </span>
            </div>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="no-print sticky top-0 z-20 h-16 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="mobileMenu = true"
                        class="lg:hidden p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300"
                        aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="truncate">
                    <h1 class="text-sm sm:text-base font-semibold text-slate-900 dark:text-white truncate">
                        {{ $title ?? 'Workspace' }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @if($user && $accessibleBranches->count() > 0)
                <form method="POST" action="{{ route('branch.switch') }}" class="flex items-center">
                    @csrf
                    <label for="branch_scope" class="sr-only">Active Branch</label>
                    <select id="branch_scope" name="branch_scope" onchange="this.form.submit()"
                            class="text-xs sm:text-sm rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-2.5 py-1.5 font-medium focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        @if($user->hasPermission('branches.switch_any'))
                            <option value="all" @selected($currentSelection === 'all')>All Branches ({{ $accessibleBranches->count() }})</option>
                        @endif
                        @foreach($accessibleBranches as $branch)
                            <option value="{{ $branch->id }}" @selected($currentSelection === (string) $branch->id)>
                                {{ $branch->name }} ({{ $branch->state_code }})
                            </option>
                        @endforeach
                    </select>
                </form>
                @endif

                @if($activeBranch)
                <a href="{{ route('pos.terminal') }}"
                   class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $activeShift ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800' : 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800' }}">
                    <span class="h-2 w-2 rounded-full {{ $activeShift ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>{{ $activeShift ? 'Shift Open' : 'Shift Closed' }}</span>
                </a>
                @endif

                <button type="button" onclick="window.retailNexaTheme.toggle()"
                        class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                        title="Toggle Light/Dark theme" aria-label="Toggle theme">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <!-- Flash Notification -->
        @if(session('status'))
        <div class="no-print mx-4 sm:mx-6 mt-4 px-4 py-2.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm">
            {{ session('status') }}
        </div>
        @endif

        <!-- Page Slot -->
        <main class="flex-1 p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>
</div>

@livewireScripts
</body>
</html>
