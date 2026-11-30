<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">ডাইং খাতা</h1>
                <p class="text-xs text-muted">Dyeing Ledger</p>
            </div>
            <a class="btn btn-primary" href="{{ route('dyeing-jobs.create') }}">
                <x-icon name="plus" class="h-4 w-4"/>
                নতুন ডাইং · Add Dyeing
            </a>
        </div>
    </x-slot>

    <div class="panel shadow-2xs border border-line bg-surface rounded-xl overflow-hidden">
        <div class="px-4 py-2.5 border-b border-line/70 flex flex-wrap items-center justify-between gap-2.5">
            <span class="text-xs font-semibold text-ink">{{ $jobs->total() }} {{ Str::plural('Job', $jobs->total()) }}</span>
            <form method="GET" class="flex items-center gap-2">
                <div class="relative min-w-[200px]">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-muted">
                        <x-icon name="search" class="h-3.5 w-3.5"/>
                    </span>
                    <input id="list-search" type="text" name="q" value="{{ request('q') }}" placeholder="খুঁজুন · Search..." class="w-full pl-8 pr-3 py-1 text-xs bg-surface border border-line rounded-lg focus:border-accent transition">
                </div>
                @if(request()->filled('q'))
                    <a href="{{ route('dyeing-jobs.index') }}" class="text-xs text-muted hover:text-ink font-medium px-1.5">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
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
                    @php
                        $totalGiven = 0;
                        $totalReturned = 0;
                        $totalCompleteGiven = 0;
                        $totalCompleteReturned = 0;
                        $toLb = fn (string|int|float $kg): string => \App\Support\Decimal::display((string) ((float) $kg * 2.20462262185));
                    @endphp
                    @forelse($jobs as $index => $job)
                        @php
                            $totals = \App\Support\JobTotals::dyeing($job->colorBlocks->flatMap->rows);
                            $totalGiven += (float) $totals['given'];
                            $totalReturned += (float) ($totals['returned'] ?? 0);
                            if ($totals['complete']) {
                                $totalCompleteGiven += (float) $totals['given'];
                                $totalCompleteReturned += (float) ($totals['returned'] ?? 0);
                            }
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $jobs->firstItem() + $index }}</td>
                            <td class="border border-line px-3 py-2.5 tabular-nums whitespace-nowrap">{{ $job->entry_date?->format('d/m/y') ?? '—' }}</td>
                            <td class="border border-line px-3 py-2.5 font-mono font-semibold whitespace-nowrap">
                                <a href="{{ route('dyeing-jobs.show', $job) }}" class="hover:underline">{{ $job->lot?->lot_number ?? '—' }}</a>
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
                            <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('dyeing-jobs.edit', $job) }}" class="btn btn-secondary btn-xs">এডিট</a>
                                    <a href="{{ route('dyeing-jobs.show', $job) }}" class="btn btn-secondary btn-xs">দেখুন</a>
                                    <x-delete-button :action="route('dyeing-jobs.destroy', $job)" label="Delete job" icon="trash" class="btn btn-danger btn-xs cursor-pointer"/>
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
                @if($jobs->count())
                    @php
                        $totalWasteKg = $totalCompleteGiven > 0 ? \App\Support\Decimal::scale(\App\Support\Decimal::of((string) $totalCompleteGiven)->minus((string) $totalCompleteReturned)) : null;
                        $totalWastePct = $totalCompleteGiven > 0 ? \App\Support\WasteCalculator::percent((string) $totalCompleteGiven, (string) $totalCompleteReturned) : null;
                    @endphp
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $totalGiven) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($totalGiven) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                <div>{{ \App\Support\Decimal::display((string) $totalReturned) }} kg</div>
                                <div class="text-[11px] font-normal text-muted">{{ $toLb($totalReturned) }} lb</div>
                            </td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">
                                @if($totalWasteKg !== null)
                                    <div class="text-rose-700">{{ \App\Support\Decimal::display($totalWasteKg) }} kg <span class="text-xs font-normal text-muted">({{ number_format((float) $totalWastePct, 2) }}%)</span></div>
                                    <div class="text-[11px] font-normal text-muted">{{ $toLb($totalWasteKg) }} lb</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if($jobs->hasPages())
            <div class="px-4 py-3 border-t border-line">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
</x-app-layout>