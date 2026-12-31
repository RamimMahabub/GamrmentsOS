<x-app-layout>
    <div x-data="{ tab: @js($activeTab) }" class="space-y-4">
        {{-- Simple Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">সুতা, নিটিং, ডাইং ও কাপড় খাতা</h1>
                <p class="text-xs text-muted">Yarn · Knitting · Dyeing · Fabric</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a x-show="tab === 'yarn'" href="{{ route('yarns.create') }}" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4"/>
                    নতুন সুতা · Add Yarn
                </a>
                <a x-show="tab === 'knitting'" x-cloak href="{{ route('knitting-jobs.create') }}" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4"/>
                    নতুন নিটিং · Add Knitting
                </a>
                <a x-show="tab === 'dyeing'" x-cloak href="{{ route('dyeing-jobs.create') }}" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4"/>
                    নতুন ডাইং · Add Dyeing
                </a>
            </div>
        </div>

        {{-- Notebook 3-Tab Bar + Simple Search --}}
        <div class="panel overflow-hidden border border-line bg-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-4 py-3">
                <div class="stage-tabs" role="tablist">
                    <button type="button"
                            @click="tab = 'yarn'"
                            :class="{ 'is-active': tab === 'yarn' }"
                            class="stage-tab">
                        <span class="stage-tab-num">১</span>
                        <span>সুতা</span>
                        <span class="stage-tab-sub">Yarn</span>
                        <span class="stage-tab-count">{{ $yarns->total() }}</span>
                    </button>

                    <button type="button"
                            @click="tab = 'knitting'"
                            :class="{ 'is-active': tab === 'knitting' }"
                            class="stage-tab">
                        <span class="stage-tab-num">২</span>
                        <span>নিটিং</span>
                        <span class="stage-tab-sub">Knitting</span>
                        <span class="stage-tab-count">{{ $knittingJobs->count() }}</span>
                    </button>

                    <button type="button"
                            @click="tab = 'dyeing'"
                            :class="{ 'is-active': tab === 'dyeing' }"
                            class="stage-tab">
                        <span class="stage-tab-num">৩</span>
                        <span>ডাইং</span>
                        <span class="stage-tab-sub">Dyeing</span>
                        <span class="stage-tab-count">{{ $dyeingJobs->count() }}</span>
                    </button>

                    <a href="{{ route('fabric.index') }}" class="stage-tab">
                        <span class="stage-tab-num">৪</span>
                        <span>কাপড়</span>
                        <span class="stage-tab-sub">Fabric</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a x-show="tab === 'yarn'" href="{{ route('yarns.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন সুতা</span><span class="stage-add-btn-sub">Add Yarn</span>
                    </a>
                    <a x-show="tab === 'knitting'" x-cloak href="{{ route('knitting-jobs.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন নিটিং</span><span class="stage-add-btn-sub">Add Knitting</span>
                    </a>
                    <a x-show="tab === 'dyeing'" x-cloak href="{{ route('dyeing-jobs.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন ডাইং</span><span class="stage-add-btn-sub">Add Dyeing</span>
                    </a>
                    <form method="GET" action="{{ route('yarns.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" :value="tab">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-muted">
                                <x-icon name="search" class="h-3.5 w-3.5"/>
                            </span>
                            <input id="list-search"
                                   type="text"
                                   name="q"
                                   value="{{ request('q') }}"
                                   placeholder="খুঁজুন · Search..."
                                   class="w-48 sm:w-56 rounded-lg border border-line bg-surface py-1.5 pl-8 pr-3 text-sm focus:border-accent">
                        </div>
                        @if(request('q'))
                            <a href="{{ route('yarns.index') }}" class="text-xs font-medium text-muted hover:text-ink">Clear</a>
                        @endif
                    </form>
                </div>
            </div>

            {{-- TAB 1: YARN (সুতা) --}}
            <div x-show="tab === 'yarn'" class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">সুতার নাম · Yarn</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">দাম · Price</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">মজুদ · Stock</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">ব্যাগ · Bags</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">মোট টাকা · Value</th>
                            <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($yarns as $index => $yarn)
                            @php
                                $availableKg = (string) ($yarn->available_kg ?? '0');
                                $availableUnit = \App\Modules\Yarn\UnitConverter::fromKg($availableKg, $defaultUnit);
                                $bags = \App\Modules\Yarn\UnitConverter::bags($availableKg, $yarn->bag_size_kg);
                                $valuation = (string) \App\Support\Decimal::of($availableKg)->multipliedBy($yarn->price_per_kg ?? '0');
                            @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">
                                    {{ $yarns->firstItem() + $index }}
                                </td>
                                <td class="border border-line px-3 py-2.5 tabular-nums whitespace-nowrap">
                                    {{ ($yarn->yarn_date ?? $yarn->created_at)?->format('d/m/y') ?? '—' }}
                                </td>
                                <td class="border border-line px-3 py-2.5">
                                    <a href="{{ route('yarns.show', $yarn) }}" class="font-semibold text-ink hover:underline">
                                        {{ $yarn->name }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $yarn->yarn_type }} · {{ $yarn->country_of_origin }}</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right tabular-nums">
                                    {{ \App\Support\Decimal::display(\App\Modules\Yarn\UnitConverter::priceFromKg($yarn->price_per_kg, $yarn->price_unit), 2) }}
                                    <span class="text-xs text-muted">{{ $currency }}/{{ $yarn->price_unit }}</span>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums">
                                    {{ \App\Support\Decimal::display($availableUnit) }} <span class="text-xs font-normal text-muted">{{ $defaultUnit }}</span>
                                    @if($defaultUnit !== 'kg')
                                        <div class="text-xs font-normal text-muted">{{ \App\Support\Decimal::display($availableKg) }} kg</div>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums">
                                    @if($yarn->bag_size_kg)
                                        {{ \App\Support\Decimal::display($bags, 2, true) }} <span class="text-xs font-normal text-muted">ব্যাগ</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums">
                                    {{ \App\Support\Decimal::display($valuation, 2) }} <span class="text-xs font-normal text-muted">{{ $currency }}</span>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('yarns.show', $yarn) }}#add-stock" class="btn btn-primary btn-xs">+ স্টক</a>
                                        <a href="{{ route('yarns.edit', $yarn) }}" class="btn btn-secondary btn-xs">এডিট</a>
                                        <form method="POST" action="{{ route('yarns.destroy', $yarn) }}" onsubmit="return confirm('এই সুতা ডিলিট করবেন?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-secondary btn-xs text-rose-700">ডিলিট</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="border border-line px-4 py-8 text-center text-muted">
                                    কোনো সুতা নেই · No yarn added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                {{ \App\Support\Decimal::display(\App\Modules\Yarn\UnitConverter::fromKg($metrics['total_kg'] ?? '0', $defaultUnit)) }} {{ $defaultUnit }}
                                @if($defaultUnit !== 'kg')
                                    <div class="text-xs font-normal text-muted">{{ \App\Support\Decimal::display($metrics['total_kg'] ?? '0') }} kg</div>
                                @endif
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                {{ \App\Support\Decimal::display($metrics['total_bags'] ?? '0', 2, true) }} ব্যাগ
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                {{ \App\Support\Decimal::display($metrics['total_valuation'] ?? '0', 2) }} {{ $currency }}
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
                @if($yarns->hasPages())
                    <div class="p-4">{{ $yarns->links('components.pagination') }}</div>
                @endif
            </div>

            {{-- TAB 2: KNITTING (নিটিং) --}}
            @php $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185)); @endphp
            <div x-show="tab === 'knitting'" x-cloak class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">লট · Lot</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">নিটিং পার্টনার ও সুতা · Partner & Yarn</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">সুতা দিয়েছি · Input</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">কাপড় পেয়েছি · Output</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">অপচয় · Waste</th>
                            <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($knittingJobs as $index => $job)
                            @php $totals = \App\Support\JobTotals::knitting($job); @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $index + 1 }}</td>
                                <td class="border border-line px-3 py-2.5 tabular-nums">{{ $job->entry_date?->format('d/m/y') ?? '—' }}</td>
                                <td class="border border-line px-3 py-2.5 font-mono font-semibold">
                                    <a href="{{ route('knitting-jobs.show', $job) }}" class="hover:underline">{{ $job->lot->lot_number }}</a>
                                </td>
                                <td class="border border-line px-3 py-2.5">
                                    <div class="font-semibold text-ink">{{ $job->company?->name ?? '—' }}</div>
                                    <div class="text-xs text-muted">{{ $job->yarnLinks->map(fn ($l) => $l->yarn?->name)->filter()->implode(', ') ?: '—' }}</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    <div>{{ \App\Support\Decimal::display($totals['input']) }} <span class="text-xs font-normal text-muted">kg</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['input']) }} lb</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    <div>{{ \App\Support\Decimal::display($totals['output']) }} <span class="text-xs font-normal text-muted">kg</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['output']) }} lb</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    @if($totals['waste'] !== null)
                                        <div class="text-rose-700">{{ \App\Support\Decimal::display($totals['waste_kg']) }} <span class="text-xs font-normal">kg</span> <span class="text-xs font-normal text-muted">({{ number_format((float) $totals['waste'], 2) }}%)</span></div>
                                        <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['waste_kg']) }} lb</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('dyeing-jobs.create', ['lot_id' => $job->lot_id]) }}" class="btn btn-primary btn-xs">ডাইং →</a>
                                        <a href="{{ route('knitting-jobs.edit', $job) }}" class="btn btn-secondary btn-xs">এডিট</a>
                                        <a href="{{ route('knitting-jobs.show', $job) }}" class="btn btn-secondary btn-xs">দেখুন</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="border border-line px-4 py-8 text-center text-muted">
                                    কোনো নিটিং এন্ট্রি নেই · No knitting jobs yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @php
                        $knitWasteKg = \App\Support\Decimal::scale(\App\Support\Decimal::of($knittingTotals['input_kg'])->minus($knittingTotals['output_kg']));
                        $knitWastePct = (float) $knittingTotals['input_kg'] > 0 ? \App\Support\WasteCalculator::percent($knittingTotals['input_kg'], $knittingTotals['output_kg']) : null;
                    @endphp
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display($knittingTotals['input_kg']) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($knittingTotals['input_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display($knittingTotals['output_kg']) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($knittingTotals['output_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                @if($knitWastePct !== null)
                                    <div class="text-rose-700">{{ \App\Support\Decimal::display($knitWasteKg) }} kg <span class="text-xs font-normal text-muted">({{ number_format((float) $knitWastePct, 2) }}%)</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($knitWasteKg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- TAB 3: DYEING (ডাইং) --}}
            <div x-show="tab === 'dyeing'" x-cloak class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">লট · Lot</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">ডাইং পার্টনার ও রঙ · Partner & Colors</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">দিয়েছি · Given</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">ফেরত পেয়েছি · Returned</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">অপচয় · Waste</th>
                            <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $dyeCompleteGiven = 0; $dyeCompleteReturned = 0; @endphp
                        @forelse($dyeingJobs as $index => $job)
                            @php
                                $totals = \App\Support\JobTotals::dyeing($job->colorBlocks->flatMap->rows);
                                if ($totals['complete']) {
                                    $dyeCompleteGiven += (float) $totals['given'];
                                    $dyeCompleteReturned += (float) ($totals['returned'] ?? 0);
                                }
                            @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $index + 1 }}</td>
                                <td class="border border-line px-3 py-2.5 tabular-nums">{{ $job->entry_date?->format('d/m/y') ?? '—' }}</td>
                                <td class="border border-line px-3 py-2.5 font-mono font-semibold">
                                    <a href="{{ route('dyeing-jobs.show', $job) }}" class="hover:underline">{{ $job->lot->lot_number }}</a>
                                    @if($job->sources->isNotEmpty())
                                        <div class="text-[10px] font-sans font-normal text-muted">
                                            Merged: {{ $job->sources->pluck('sourceLot.lot_number')->filter()->unique()->implode(' + ') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5">
                                    <div class="font-semibold text-ink">{{ $job->company?->name ?? '—' }}</div>
                                    <div class="text-xs text-muted">{{ $job->colorBlocks->map(fn ($b) => $b->color?->name)->filter()->implode(', ') ?: '—' }}</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    <div>{{ \App\Support\Decimal::display($totals['given']) }} <span class="text-xs font-normal text-muted">kg</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['given']) }} lb</div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    @if($totals['returned'] !== null)
                                        <div>{{ \App\Support\Decimal::display($totals['returned']) }} <span class="text-xs font-normal text-muted">kg</span></div>
                                        <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['returned']) }} lb</div>
                                    @else
                                        <span class="text-xs font-normal text-amber-700">বাকি · Pending</span>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">
                                    @if($totals['waste_kg'] !== null)
                                        <div class="text-rose-700">{{ \App\Support\Decimal::display($totals['waste_kg']) }} <span class="text-xs font-normal">kg</span> <span class="text-xs font-normal text-muted">({{ number_format((float) $totals['waste'], 2) }}%)</span></div>
                                        <div class="text-[11px] font-normal text-muted">{{ $toLb($totals['waste_kg']) }} lb</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('dyeing-jobs.edit', $job) }}" class="btn btn-secondary btn-xs">এডিট</a>
                                        <a href="{{ route('dyeing-jobs.show', $job) }}" class="btn btn-secondary btn-xs">দেখুন</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="border border-line px-4 py-8 text-center text-muted">
                                    কোনো ডাইং এন্ট্রি নেই · No dyeing jobs yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @php
                        $dyeTabWasteKg = $dyeCompleteGiven > 0 ? \App\Support\Decimal::scale(\App\Support\Decimal::of((string) $dyeCompleteGiven)->minus((string) $dyeCompleteReturned)) : null;
                        $dyeTabWastePct = $dyeCompleteGiven > 0 ? \App\Support\WasteCalculator::percent((string) $dyeCompleteGiven, (string) $dyeCompleteReturned) : null;
                    @endphp
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display($dyeingTotals['given_kg']) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($dyeingTotals['given_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display($dyeingTotals['returned_kg']) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($dyeingTotals['returned_kg']) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                @if($dyeTabWasteKg !== null)
                                    <div class="text-rose-700">{{ \App\Support\Decimal::display($dyeTabWasteKg) }} kg <span class="text-xs font-normal text-muted">({{ number_format((float) $dyeTabWastePct, 2) }}%)</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($dyeTabWasteKg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
