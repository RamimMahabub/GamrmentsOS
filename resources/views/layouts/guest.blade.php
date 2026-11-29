<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#131316">
    <link rel="icon" type="image/png" href="{{ asset(config('brand.logo')) }}">
    <title>Sign in &middot; {{ config('brand.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="auth-page font-sans antialiased text-white selection:bg-[#d5ff27] selection:text-[#1b2000]">
    <!-- Top 3px brand stripe matching Fahim Product crimson & royal blue -->
    <div class="fixed inset-x-0 top-0 z-50 h-1 bg-gradient-to-r from-[#d70a46] via-[#d70a46] to-[#0a3f8f]"></div>

    <div class="flex min-h-screen relative overflow-hidden">
        <!-- Ambient brand lighting -->
        <div class="pointer-events-none absolute -top-32 -left-32 h-[560px] w-[560px] rounded-full bg-[#d70a46] opacity-[0.09] blur-[150px]"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/4 h-[520px] w-[520px] rounded-full bg-[#0a3f8f] opacity-[0.12] blur-[150px]"></div>
        <div class="pointer-events-none absolute -bottom-40 right-10 h-[500px] w-[500px] rounded-full bg-[#d5ff27] opacity-[0.03] blur-[150px]"></div>

        <!-- Left Hero / Brand section -->
        <div class="auth-art hidden w-1/2 flex-col justify-between p-12 text-white lg:flex xl:p-16 border-r border-white/10 relative z-10">
            <div class="auth-orbit" aria-hidden="true"></div>

            <!-- Prominent Transparent Logo Lockup -->
            <a href="{{ route('dashboard') }}" class="relative flex items-center gap-4 tracking-tight">
                <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }} logo" class="h-16 w-auto shrink-0 drop-shadow-[0_6px_20px_rgba(0,0,0,0.65)]">
                <div>
                    <span class="block text-3xl font-extrabold leading-none tracking-tight text-white">{{ config('brand.name') }}</span>
                    <span class="mt-1.5 block text-xs font-medium text-neutral-300">{{ config('brand.tagline') }}</span>
                    <span class="mt-2 block h-0.5 w-28 rounded-full bg-gradient-to-r from-[#d70a46] to-[#0a3f8f]"></span>
                </div>
            </a>

            <div class="relative py-8">
                <div class="eyebrow mb-4 inline-flex items-center gap-2 text-[#d5ff27] tracking-widest text-[11px] font-mono">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#d5ff27] animate-pulse"></span>
                    HOSIERY MANUFACTURING &amp; WHOLESALE
                </div>
                <h1 class="max-w-lg text-4xl leading-tight font-bold xl:text-5xl text-white tracking-tight">
                    Every thread.<br>
                    Every lot.<br>
                    <span class="text-[#d5ff27] drop-shadow-sm">Complete factory control.</span>
                </h1>
                <p class="mt-4 max-w-md text-sm leading-6 text-neutral-300 font-normal">
                    {{ config('brand.tagline_bn') }} — yarn stock, knitting, dyeing, cutting, sewing, packing &amp; exact lot costing.
                </p>

                <!-- Core Modules Grid -->
                <div class="mt-7 grid grid-cols-2 gap-3 max-w-lg">
                    <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur-sm">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d5ff27]/10 text-[#d5ff27] border border-[#d5ff27]/20">
                            <x-icon name="spool" class="h-4 w-4"/>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-white">Yarn &amp; Knitting</div>
                            <div class="text-[11px] text-neutral-300 leading-tight mt-0.5">Stock bags, DIA programs &amp; wastage</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur-sm">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d5ff27]/10 text-[#d5ff27] border border-[#d5ff27]/20">
                            <x-icon name="drop" class="h-4 w-4"/>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-white">Dyeing &amp; Market Rolls</div>
                            <div class="text-[11px] text-neutral-300 leading-tight mt-0.5">Color lots, roll weights &amp; fabric stock</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur-sm">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d5ff27]/10 text-[#d5ff27] border border-[#d5ff27]/20">
                            <x-icon name="scissors" class="h-4 w-4"/>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-white">Sando &amp; Underpants</div>
                            <div class="text-[11px] text-neutral-300 leading-tight mt-0.5">Cutting, sewing stations &amp; QC logs</div>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/[0.04] p-3 backdrop-blur-sm">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#d5ff27]/10 text-[#d5ff27] border border-[#d5ff27]/20">
                            <x-icon name="package" class="h-4 w-4"/>
                        </span>
                        <div>
                            <div class="text-xs font-semibold text-white">Packing &amp; Cost Sheet</div>
                            <div class="text-[11px] text-neutral-300 leading-tight mt-0.5">Dozen packing, overheads &amp; exact cost</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- High-Contrast Official Business Contact Card -->
            <div class="relative rounded-2xl border border-white/15 bg-white/[0.06] px-5 py-4 backdrop-blur-md">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-bold text-white">{{ config('brand.name') }}</div>
                        <div class="mt-0.5 text-xs text-neutral-200">{{ config('brand.address') }}</div>
                    </div>
                    <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-9 w-auto opacity-90">
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 border-t border-white/10 pt-2.5 text-xs text-neutral-200">
                    <span>Telephone: <strong class="font-mono text-white">{{ config('brand.telephone') }}</strong></span>
                    <span>Mobile: <strong class="font-mono text-[#d5ff27]">{{ config('brand.mobile') }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Right Login Card section -->
        <div class="flex flex-1 items-center justify-center px-6 py-12 sm:px-12 relative z-10">
            <div class="w-full max-w-md">
                <div class="auth-card relative overflow-hidden">
                    <!-- Top 2-tone brand accent inside card -->
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#d70a46] via-[#d70a46] to-[#0a3f8f]"></div>

                    <!-- Prominent Centered Logo & Shop Name -->
                    <div class="mb-7 text-center">
                        <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }} logo" class="mx-auto h-16 w-auto drop-shadow-[0_6px_16px_rgba(0,0,0,0.5)]">
                        <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white">{{ config('brand.name') }}</h1>
                        <p class="mt-1 text-xs font-medium text-neutral-300">{{ config('brand.tagline') }}</p>
                        <div class="mx-auto mt-4 h-px w-24 bg-gradient-to-r from-transparent via-white/25 to-transparent"></div>
                    </div>

                    {{ $slot }}
                </div>

                <div class="mt-5 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 text-center text-xs leading-5 text-neutral-300">
                    <div class="font-semibold text-white">{{ config('brand.address') }}</div>
                    <div class="mt-0.5 text-[11px] text-neutral-300">
                        Tel: <span class="font-mono text-white">{{ config('brand.telephone') }}</span>
                        &nbsp;&middot;&nbsp;
                        Mobile: <span class="font-mono text-[#d5ff27]">{{ config('brand.mobile') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @livewireScriptConfig
</body>
</html>
