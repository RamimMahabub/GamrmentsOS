<x-app-layout>
    @php
        $totalLb = \App\Support\Decimal::display(\App\Modules\Yarn\UnitConverter::fromKg($totalKg, 'lb'));
        $stageLabels = [
            'knitting' => ['bn' => 'নিটিং', 'en' => 'Knitting', 'cls' => 'bg-lime-100 text-lime-900', 'dot' => 'bg-lime-600'],
            'dyeing' => ['bn' => 'ডাইং', 'en' => 'Dyeing', 'cls' => 'bg-purple-100 text-purple-800', 'dot' => 'bg-purple-600'],
            'cutting' => ['bn' => 'কাটিং', 'en' => 'Cutting', 'cls' => 'bg-blue-100 text-blue-800', 'dot' => 'bg-blue-600'],
            'sewing' => ['bn' => 'সুইং', 'en' => 'Sewing', 'cls' => 'bg-emerald-100 text-emerald-800', 'dot' => 'bg-emerald-600'],
            'packing' => ['bn' => 'প্যাকিং', 'en' => 'Packing', 'cls' => 'bg-indigo-100 text-indigo-800', 'dot' => 'bg-indigo-600'],
            'dispatched' => ['bn' => 'সম্পন্ন', 'en' => 'Dispatched', 'cls' => 'bg-emerald-100 text-emerald-900 border border-emerald-300 font-bold', 'dot' => 'bg-emerald-600'],
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3.5 shadow-2xs">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-12 w-auto shrink-0">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink">ড্যাশবোর্ড · {{ config('brand.name') }}</h1>
                    <p class="text-xs text-muted mt-0.5">কারখানার আজকের অবস্থা — নিচের ধাপ দেখে সরাসরি কাজে যান।</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="btn btn-secondary" href="{{ route('yarns.create') }}">
                    <x-icon name="plus" class="h-3.5 w-3.5"/>
                    নতুন সুতা · Add Yarn
                </a>
                <a class="btn btn-secondary" href="{{ route('fabric.market-lot.create') }}">
                    <x-icon name="plus" class="h-3.5 w-3.5"/>
                    মার্কেট কাপড় · Market Rolls
                </a>
                <a class="btn btn-primary" href="{{ route('knitting-jobs.create') }}">
                    <x-icon name="plus" class="h-3.5 w-3.5"/>
                    নতুন নিটিং · New Knitting
                </a>
            </div>
        </div>
    </x-slot>

    {{-- Step-by-Step Factory Flow (1 clean row, easy to scan) --}}
    <section class="panel mb-4 overflow-hidden">
        <div class="panel-head bg-canvas/40">
            <div>
                <h2>কারখানার কাজের ধাপ · Factory Steps</h2>
                <p class="hint">যে ধাপে কাজ করতে চান সেটিতে ক্লিক করুন · Click any step to open</p>
            </div>
            <span class="pill text-xs font-semibold">
                চলমান লট · Active: <strong class="ml-1 text-ink">{{ $activeLotsCount }}</strong> / {{ $totalLotsCount }}
            </span>
        </div>

        <div class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-3 lg:grid-cols-6">
            {{-- 1. Yarn --}}
            <a href="{{ route('yarns.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">১</span>
                    <x-icon name="spool" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">সুতা</div>
                    <div class="text-[11px] text-muted">Yarn Stock</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ \App\Support\Decimal::display($totalKg) }} <span class="text-xs font-normal text-muted">kg</span></div>
                    <div class="text-[11px] tabular-nums text-muted">{{ $totalLb }} lb</div>
                </div>
            </a>

            {{-- 2. Knitting --}}
            <a href="{{ route('knitting-jobs.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">২</span>
                    <x-icon name="layers" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">নিটিং</div>
                    <div class="text-[11px] text-muted">Knitting</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ $counts['knitting'] ?? 0 }} <span class="text-xs font-normal text-muted">লট · lots</span></div>
                    <div class="text-[11px] text-accent font-medium">নিটিং খাতা &rarr;</div>
                </div>
            </a>

            {{-- 3. Dyeing --}}
            <a href="{{ route('dyeing-jobs.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">৩</span>
                    <x-icon name="drop" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">ডাইং ও কাপড়</div>
                    <div class="text-[11px] text-muted">Dyeing &amp; Fabric</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ $counts['dyeing'] ?? 0 }} <span class="text-xs font-normal text-muted">লট · lots</span></div>
                    <div class="text-[11px] text-accent font-medium">ডাইং খাতা &rarr;</div>
                </div>
            </a>

            {{-- 4. Cutting --}}
            <a href="{{ route('cutting.body.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">৪</span>
                    <x-icon name="scissors" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">কাটিং</div>
                    <div class="text-[11px] text-muted">Cutting</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ $availableRollsCount }} <span class="text-xs font-normal text-muted">রোল প্রস্তুত</span></div>
                    <div class="text-[11px] text-accent font-medium">কাটিংয়ে যান &rarr;</div>
                </div>
            </a>

            {{-- 5. Sewing --}}
            <a href="{{ route('sewing-jobs.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">৫</span>
                    <x-icon name="factory" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">সুইং ও আয়রন</div>
                    <div class="text-[11px] text-muted">Sewing &amp; Iron</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ $counts['sewing'] ?? 0 }} <span class="text-xs font-normal text-muted">লট · lots</span></div>
                    <div class="text-[11px] text-accent font-medium">সুইং খাতা &rarr;</div>
                </div>
            </a>

            {{-- 6. Packing --}}
            <a href="{{ route('packing-jobs.index') }}" class="group flex flex-col justify-between rounded-xl border border-line bg-canvas/40 p-3.5 transition hover:border-accent hover:bg-surface">
                <div class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-ink text-xs font-bold text-[#d5ff27]">৬</span>
                    <x-icon name="package" class="h-4 w-4 text-muted group-hover:text-accent"/>
                </div>
                <div class="mt-3">
                    <div class="text-sm font-bold text-ink">প্যাকিং</div>
                    <div class="text-[11px] text-muted">Packing</div>
                </div>
                <div class="mt-3 border-t border-line/70 pt-2.5">
                    <div class="text-base font-extrabold tabular-nums text-ink">{{ $counts['packing'] ?? 0 }} <span class="text-xs font-normal text-muted">লট · lots</span></div>
                    <div class="text-[11px] text-accent font-medium">প্যাকিং খাতা &rarr;</div>
                </div>
            </a>
        </div>
    </section>

    {{-- Two Simple Tables: Recent Lots & Yarn Stock --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">
        {{-- Recent Lots (3 cols) --}}
        <section class="panel overflow-hidden lg:col-span-3">
            <div class="panel-head bg-canvas/40">
                <div>
                    <h2>সাম্প্রতিক লটসমূহ · Recent Lots</h2>
                    <p class="hint">কোন লট এখন কোন ধাপে আছে দেখুন ও খরচ হিসাব করুন</p>
                </div>
                <a href="{{ route('fabric.index') }}" class="btn btn-secondary btn-xs">সব কাপড় · Fabric &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="border border-line px-3 py-2 text-left font-semibold">লট নম্বর · Lot</th>
                            <th class="border border-line px-3 py-2 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2 text-left font-semibold">বর্তমান ধাপ · Stage</th>
                            <th class="border border-line px-3 py-2 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lots as $lot)
                            @php
                                $st = $stageLabels[$lot->current_stage] ?? $stageLabels['knitting'];
                            @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 whitespace-nowrap">
                                    <a class="font-mono font-bold text-ink hover:underline" href="{{ route('lots.show', $lot) }}">
                                        {{ $lot->lot_number }}
                                    </a>
                                    <div class="text-[11px] text-muted">
                                        {{ $lot->isUnderpants() ? 'আন্ডারপ্যান্টস · ' . ucfirst($lot->product_type) : 'স্যান্ডো · Sando' }}
                                        @if($lot->fabric_source === 'market_purchase')
                                            · মার্কেট কাপড়
                                        @elseif($lot->knittingJob?->company?->name)
                                            · {{ $lot->knittingJob->company->name }}
                                        @endif
                                    </div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-xs tabular-nums text-muted whitespace-nowrap">
                                    {{ $lot->lot_date->format('d/m/y') }}
                                </td>
                                <td class="border border-line px-3 py-2.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $st['cls'] }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $st['dot'] }}"></span>
                                        {{ $st['bn'] }} · {{ $st['en'] }}
                                    </span>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a class="btn btn-secondary btn-xs" href="{{ route('lots.show', $lot) }}">বিস্তারিত</a>
                                        <a class="btn btn-secondary btn-xs" href="{{ route('lots.cost-sheet', $lot) }}">খরচ · Cost</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="border border-line px-4 py-8 text-center text-muted">
                                    এখনো কোনো লট তৈরি হয়নি। উপরের <strong>নতুন নিটিং</strong> বা <strong>মার্কেট কাপড়</strong> বাটনে ক্লিক করে শুরু করুন।
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Yarn Stock (2 cols) --}}
        <section class="panel overflow-hidden lg:col-span-2">
            <div class="panel-head bg-canvas/40">
                <div>
                    <h2>মজুদ সুতা · Yarn Stock</h2>
                    <p class="hint">গুদামে থাকা সুতার ওজন ও ব্যাগ</p>
                </div>
                <a href="{{ route('yarns.index') }}" class="btn btn-secondary btn-xs">সব সুতা &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="border border-line px-3 py-2 text-left font-semibold">সুতা · Yarn</th>
                            <th class="border border-line px-3 py-2 text-right font-semibold">মজুদ · Stock</th>
                            <th class="border border-line px-3 py-2 text-right font-semibold">ব্যাগ · Bags</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($yarns as $yarn)
                            @php
                                $availKg = (string) ($yarn->available_kg ?? '0');
                                $availLb = \App\Support\Decimal::display(\App\Modules\Yarn\UnitConverter::fromKg($availKg, 'lb'));
                                $bags = \App\Support\Decimal::display(\App\Modules\Yarn\UnitConverter::bags($availKg, $yarn->bag_size_kg), 2, true);
                            @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5">
                                    <a class="font-semibold text-ink hover:underline" href="{{ route('yarns.show', $yarn) }}">
                                        {{ $yarn->name }}
                                    </a>
                                    <div class="text-[11px] text-muted">{{ $yarn->yarn_type }} · {{ $yarn->country_of_origin }}</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                    <div class="font-bold text-ink">{{ \App\Support\Decimal::display($availKg) }} kg</div>
                                    <div class="text-[11px] text-muted">{{ $availLb }} lb</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right tabular-nums whitespace-nowrap">
                                    <span class="pill font-mono font-semibold">{{ $bags }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="border border-line px-4 py-8 text-center text-muted">
                                    গুদামে কোনো সুতা নেই। <a href="{{ route('yarns.create') }}" class="link font-semibold">নতুন সুতা যোগ করুন &rarr;</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
