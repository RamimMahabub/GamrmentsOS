<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#efeff2">
    <link rel="icon" type="image/png" href="{{ asset(config('brand.logo')) }}">
    <title>{{ config('brand.name', 'Fahim Product') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="workspace-shell font-sans antialiased" x-data="{sidebar:false, collapsed:false, desktop:window.matchMedia('(min-width: 1024px)').matches, init(){try{this.collapsed=localStorage.getItem('garmentos-sidebar-collapsed')==='true'}catch{}}, toggleSidebar(){this.collapsed=!this.collapsed;try{localStorage.setItem('garmentos-sidebar-collapsed',String(this.collapsed))}catch{}}}" :class="{'sidebar-collapsed':collapsed && desktop}" @resize.window="desktop=window.matchMedia('(min-width: 1024px)').matches" @keydown.escape.window="sidebar=false">
    <button x-show="sidebar" x-cloak @click="sidebar=false" class="fixed inset-0 z-30 bg-black/70 backdrop-blur-sm lg:hidden" aria-label="Close navigation"></button>
    <aside x-data="{scrolling:false, scrollTimer:null}" @scroll.passive="scrolling=true; clearTimeout(scrollTimer); scrollTimer=setTimeout(()=>scrolling=false,800)" id="workspace-navigation" class="app-sidebar fixed z-40 flex flex-col overflow-y-auto py-4 transition-transform lg:translate-x-0" :class="[sidebar ? 'translate-x-0' : '-translate-x-[110%]', {'is-scrolling':scrolling}]" :inert="!sidebar && !desktop">
        <!-- Prominent Fahim Product Brand Header -->
        <div class="sidebar-brand flex items-center justify-between gap-2 px-4 pb-3 border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 tracking-tight" aria-label="{{ config('brand.name') }} dashboard">
                <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }} logo" class="h-10 w-auto shrink-0 drop-shadow-[0_2px_6px_rgba(0,0,0,0.5)]">
                <span class="sidebar-copy min-w-0">
                    <span class="block truncate text-[15px] font-extrabold leading-tight text-white">{{ config('brand.name') }}</span>
                    <span class="block truncate text-[10px] font-medium leading-tight text-[#d5ff27]">Hosiery &amp; Wholesale</span>
                </span>
            </a>
            <button type="button" class="sidebar-toggle hidden lg:flex" @click="toggleSidebar()" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :aria-expanded="!collapsed" aria-controls="workspace-navigation" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"><svg class="h-4 w-4 transition-transform" :class="collapsed ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 5-5 5 5 5"/></svg></button>
        </div>
        <div class="eyebrow sidebar-copy mt-4 px-6 text-[10px]">Workspace</div>
        <nav class="sidebar-nav mt-2.5 space-y-1" aria-label="Main navigation">
            @foreach(config('navigation') as $item)
                <a href="{{ route($item['route']) }}" title="{{ $item['sublabel'] ?? $item['label'] }}" aria-label="{{ $item['sublabel'] ?? $item['label'] }}" @if(request()->routeIs($item['active'])) aria-current="page" @endif class="nav-item {{ request()->routeIs($item['active']) ? 'active' : '' }}"><span class="nav-icon"><x-icon :name="$item['icon']"/></span><span class="sidebar-copy min-w-0"><span class="block truncate leading-tight">{{ $item['label'] }}</span>@if(!empty($item['sublabel']))<span class="block truncate text-[10px] opacity-70 leading-tight mt-0.5">{{ $item['sublabel'] }}</span>@endif</span></a>
            @endforeach
        </nav>
        <div class="sidebar-copy mt-auto px-4 pt-4">
            <div class="workspace-card p-3 space-y-1.5 border border-white/15 bg-white/[0.06]">
                <div class="flex items-center gap-2 text-xs font-bold text-white">
                    <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-4 w-auto shrink-0">
                    <span class="truncate">{{ config('brand.name') }}</span>
                </div>
                <p class="text-[11px] leading-4 text-neutral-300">
                    {{ config('brand.short_address') }}<br>
                    <span class="font-mono text-white">Tel: {{ config('brand.telephone') }}</span><br>
                    <span class="font-mono text-[#d5ff27]">{{ config('brand.mobile') }}</span>
                </p>
            </div>
        </div>
        <a href="{{ route('profile.edit') }}" title="Your account" aria-label="Your account" class="sidebar-account mx-4 mt-3 flex items-center gap-2.5 rounded-xl p-1.5 transition hover:bg-hover">
            <span class="avatar h-7 w-7 text-[11px] shrink-0">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
            <span class="sidebar-copy min-w-0"><span class="block truncate text-xs font-medium text-ink">{{ auth()->user()->name }}</span><span class="text-[10px] text-muted">Owner workspace</span></span>
        </a>
    </aside>
    <div class="workspace-main">
        <!-- Subtle Crimson-to-Blue Brand Accent Bar across the top of every page -->
        <div class="h-[3px] w-full bg-gradient-to-r from-[#d70a46] via-[#d70a46] to-[#0a3f8f]"></div>
        <header class="app-topbar sticky top-0 z-20 flex h-[50px] items-center justify-between px-4 lg:px-6">
            <div class="flex items-center gap-2.5 min-w-0">
                <button @click="sidebar=true" class="btn btn-secondary btn-xs lg:hidden" aria-label="Open navigation" aria-controls="workspace-navigation" :aria-expanded="sidebar"><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 5h14M3 10h14M3 15h14"/></svg></button>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 shrink-0">
                    <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-6 w-auto">
                    <span class="text-xs font-extrabold tracking-tight text-ink">{{ config('brand.name') }}</span>
                </a>
                <span class="text-faint">/</span>
                <span class="truncate text-xs font-semibold text-muted">{{ collect(config('navigation'))->first(fn($item)=>request()->routeIs($item['active']))['label'] ?? 'Lot trace' }}</span>
            </div>
            <div class="flex items-center gap-3.5">
                <div class="hidden xl:flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1 text-[11px] text-muted shadow-2xs">
                    <span class="font-semibold text-ink">{{ config('brand.short_address') }}</span>
                    <span class="text-faint">&middot;</span>
                    <span class="font-mono">Tel: {{ config('brand.telephone') }}</span>
                    <span class="text-faint">&middot;</span>
                    <span class="font-mono font-semibold text-ink">{{ config('brand.mobile') }}</span>
                </div>
                <span class="hidden text-xs font-medium text-muted sm:block">{{ now()->format('d/m/y') }}</span>
                <div x-data="{open:false}" class="relative" @keydown.escape.stop="open=false">
                    <button @click="open=!open" class="avatar h-7 w-7 text-xs" aria-label="User menu" :aria-expanded="open">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</button>
                    <div x-show="open" x-cloak @click.outside="open=false" x-transition.opacity class="panel absolute right-0 z-50 mt-2 w-40 p-1.5 text-xs">
                        <a class="menu-item" href="{{ route('profile.edit') }}">Account</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="menu-item">Sign out</button></form>
                    </div>
                </div>
            </div>
        </header>
        <main class="mx-auto max-w-[1680px] px-3.5 py-3.5 lg:px-6 lg:py-4">
            @isset($header)<div class="mb-3.5">{{ $header }}</div>@endisset
            @if(session('status'))<div role="status" class="mb-3 rounded-lg border border-accent-line bg-accent-soft px-3.5 py-2 text-xs text-accent">{{ session('status') }}</div>@endif
            @if($errors->any())<div role="alert" class="mb-3 rounded-lg border border-danger-line bg-danger-soft p-3 text-xs text-danger"><strong>Check these details before saving:</strong><ul class="mt-1 list-disc space-y-0.5 pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            {{ $slot }}
            <footer class="mt-8 rounded-xl border border-line bg-surface px-4 py-3.5 text-xs text-muted shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-8 w-auto shrink-0">
                        <div>
                            <div class="flex flex-wrap items-center gap-x-2">
                                <strong class="text-sm font-extrabold text-ink">{{ config('brand.name') }}</strong>
                                <span class="text-[11px] font-medium text-muted">{{ config('brand.tagline') }}</span>
                            </div>
                            <div class="text-[11px] text-muted">{{ config('brand.address') }}</div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px]">
                        <span>Telephone: <a href="tel:{{ config('brand.telephone') }}" class="font-mono font-semibold text-ink hover:underline">{{ config('brand.telephone') }}</a></span>
                        <span>Mobile: <a href="tel:{{ preg_replace('/\s+/', '', config('brand.mobile')) }}" class="font-mono font-semibold text-ink hover:underline">{{ config('brand.mobile') }}</a></span>
                        <span class="hidden sm:inline text-faint">|</span>
                        <span class="text-[10px]">Weights in kg ({{ strtoupper($defaultUnit ?? 'lb') }})</span>
                    </div>
                </div>
            </footer>
        </main>
    </div>
    <x-excel-preview-modal/>
    @livewireScriptConfig
</body>
</html>
