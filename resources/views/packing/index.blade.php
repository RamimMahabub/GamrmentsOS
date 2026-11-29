<x-app-layout>
    <div x-data="{ tab: 'jobs' }" class="space-y-4">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">প্যাকিং খাতা · Packing</h1>
                <p class="text-xs text-muted">পলি, স্টিকার ও ৬-পিস প্যাকেটের হিসাব · Packing Ledger</p>
            </div>
            <a class="btn btn-primary" href="{{ route('packing-jobs.create') }}">
                <x-icon name="plus" class="h-4 w-4"/>
                নতুন প্যাকিং · Add Packing
            </a>
        </div>

        {{-- Lots Ready for Dispatch / Dispatched Pipeline Ribbon --}}
        @php
            $lotsForDispatch = $lots->filter(fn($l) => $l->packingRows()->exists());
        @endphp
        @if($lotsForDispatch->isNotEmpty())
            <section class="rounded-xl border border-line bg-surface p-3 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div>
                        <h3 class="text-xs font-bold text-ink flex items-center gap-1.5">
                            <x-icon name="check" class="h-3.5 w-3.5 text-accent"/>
                            লট ডিসপ্যাচ অবস্থা · Lot Dispatch Status
                        </h3>
                        <p class="text-[11px] text-muted">সব পিস প্যাকিং এবং সব রোল কাটিং শেষ হলে লট ডিসপ্যাচ হিসেবে চিহ্নিত হয়।</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach($lotsForDispatch as $dLot)
                        @php
                            $isAutoEligible = $dLot->isEligibleForAutoDispatch();
                            $hasRemainingRolls = $dLot->hasRemainingBodyRolls();
                            $hasUnpacked = $dLot->hasUnpackedFinishedPieces();
                        @endphp
                        <div class="rounded-lg border p-2.5 {{ $dLot->is_dispatched ? 'border-emerald-200 bg-emerald-50/40' : 'border-line bg-raised/30' }} flex flex-col justify-between gap-2">
                            <div class="flex items-center justify-between">
                                <a href="{{ route('lots.show', $dLot) }}" class="font-mono font-bold text-xs text-ink hover:underline">
                                    {{ $dLot->lot_number }}
                                </a>
                                @if($dLot->is_dispatched)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                        ডিসপ্যাচ · Dispatched
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-semibold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-600"></span>
                                        চলছে · In Packing
                                    </span>
                                @endif
                            </div>
                            <div class="text-[11px] text-muted space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span>{{ $dLot->tracksRollWeights() ? 'বাকি রোল · Uncut rolls:' : 'বাকি কাপড় · Uncut fabric:' }}</span>
                                    <strong class="{{ $hasRemainingRolls ? 'text-amber-700' : 'text-emerald-700' }}">
                                        {{ $hasRemainingRolls ? 'বাকি আছে · Remaining' : 'সব কাটা শেষ · All cut' }}
                                    </strong>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>তৈরি পিস · Finished:</span>
                                    <strong class="{{ $hasUnpacked ? 'text-blue-700' : 'text-emerald-700' }}">
                                        {{ $hasUnpacked ? 'প্যাকিং বাকি · Left' : 'সব প্যাকিং শেষ · All packed' }}
                                    </strong>
                                </div>
                            </div>
                            <div class="pt-1.5 border-t border-line/60 flex items-center justify-between gap-2">
                                @if($dLot->is_dispatched)
                                    <span class="text-[10px] text-emerald-800 font-medium">সম্পন্ন: {{ $dLot->dispatched_at?->format('d/m/y') ?? 'Done' }}</span>
                                    <form method="POST" action="{{ route('lots.undispatch', $dLot) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-[10px] text-muted hover:text-ink font-semibold underline" onclick="return confirm('Reopen lot {{ $dLot->lot_number }}?')">
                                            পুনরায় খুলুন · Reopen
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-muted">{{ $isAutoEligible ? 'ডিসপ্যাচের জন্য প্রস্তুত' : 'প্যাকিং চলছে' }}</span>
                                    <form method="POST" action="{{ route('lots.dispatch', $dLot) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-xs !py-0.5 !px-2 text-[10px]" onclick="return confirm('Dispatch lot {{ $dLot->lot_number }} and mark production finished?')">
                                            ডিসপ্যাচ · Dispatch &rarr;
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Unified Tabbed Panel --}}
        <div class="panel overflow-hidden border border-line bg-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-4 py-3">
                <div class="stage-tabs" role="tablist">
                    <button type="button" @click="tab = 'jobs'" :class="{ 'is-active': tab === 'jobs' }" class="stage-tab">
                        <span class="stage-tab-num">১</span>
                        <span>প্যাকিং খাতা</span>
                        <span class="stage-tab-sub">Packing jobs</span>
                        <span class="stage-tab-count">{{ $jobs->total() }}</span>
                    </button>
                    <button type="button" @click="tab = 'materials'" :class="{ 'is-active': tab === 'materials' }" class="stage-tab">
                        <span class="stage-tab-num">২</span>
                        <span>প্যাকিং সামগ্রী</span>
                        <span class="stage-tab-sub">Materials</span>
                        <span class="stage-tab-count">{{ $materialsSummary->count() }}</span>
                    </button>
                    <a href="{{ route('lots.packing-materials.index') }}" class="stage-tab">
                        <span class="stage-tab-num">৩</span>
                        <span>লট সামগ্রী</span>
                        <span class="stage-tab-sub">Lot Materials</span>
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a x-show="tab === 'jobs'" href="{{ route('packing-jobs.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন প্যাকিং</span><span class="stage-add-btn-sub">Add Packing</span>
                    </a>
                    <a x-show="tab === 'materials'" x-cloak href="{{ route('packing-materials.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন সামগ্রী</span><span class="stage-add-btn-sub">Add Material</span>
                    </a>

                    <form x-show="tab === 'jobs'" method="GET" class="flex flex-wrap items-center gap-1.5 text-xs">
                        <input type="date" name="from" value="{{ request('from') }}" aria-label="From date" class="py-1 px-2 rounded-lg border border-line bg-surface text-ink text-xs">
                        <span class="text-xs text-muted">-</span>
                        <input type="date" name="to" value="{{ request('to') }}" aria-label="To date" class="py-1 px-2 rounded-lg border border-line bg-surface text-ink text-xs">
                        <select name="staff_id" class="py-1 px-2 rounded-lg border border-line bg-surface text-ink text-xs font-medium">
                            <option value="">সব অপারেটর · All</option>
                            @foreach($staffs as $staff)
                                <option value="{{ $staff->id }}" @selected(request('staff_id') == $staff->id)>{{ $staff->name }}</option>
                            @endforeach
                        </select>
                        <select name="lot_id" class="py-1 px-2 rounded-lg border border-line bg-surface text-ink text-xs font-medium">
                            <option value="">সব লট · All lots</option>
                            @foreach($lots as $lot)
                                <option value="{{ $lot->id }}" @selected(request('lot_id') == $lot->id)>{{ $lot->lot_number }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-secondary btn-xs">খুঁজুন · Filter</button>
                        @if(request()->hasAny(['from', 'to', 'staff_id', 'lot_id']))
                            <a href="{{ route('packing-jobs.index') }}" class="text-xs text-muted hover:text-ink px-1">Reset</a>
                        @endif
                    </form>

                    <a x-show="tab === 'materials'" x-cloak href="{{ route('packing-materials.index') }}" class="btn btn-secondary btn-xs">
                        সব সামগ্রী দেখুন · Manage All &rarr;
                    </a>
                </div>
            </div>

            {{-- TAB 1: PACKING JOBS --}}
            <div x-show="tab === 'jobs'" class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">অপারেটর · Operator</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">ব্যাচ · Batches packed</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">প্যাকেট · Packets</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">ডজন · Dozens</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">মোট পিস · Pieces</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">নোট · Notes</th>
                            <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $index => $job)
                            @php
                                $jobPieces = $job->rows->sum('total_pieces');
                                $jobPackets = $job->rows->sum('packets');
                                $jobDozens = \App\Support\Decimal::scale(\App\Support\Decimal::sum($job->rows->pluck('dozens')));
                            @endphp
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $jobs->firstItem() + $index }}</td>
                                <td class="border border-line px-3 py-2.5 tabular-nums whitespace-nowrap font-semibold text-ink">
                                    <a href="{{ route('packing-jobs.show', $job) }}" class="hover:underline">{{ $job->packing_date->format('d/m/y') }}</a>
                                </td>
                                <td class="border border-line px-3 py-2.5 font-semibold text-ink">{{ $job->staff->name }}</td>
                                <td class="border border-line px-3 py-2.5">
                                    <div class="flex flex-wrap gap-1 max-w-md">
                                        @foreach($job->rows->take(3) as $row)
                                            <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[#f0f2f5] text-[11px] text-ink font-medium">
                                                <span>{{ $row->lot->lot_number }}</span>
                                                <span class="text-faint">•</span>
                                                <span>{{ $row->color }}</span>
                                                <span class="text-faint">•</span>
                                                <span class="font-bold text-accent">{{ $row->size ?: 'DIA '.$row->dia }}</span>
                                                <span class="text-muted">({{ number_format($row->total_pieces) }} pcs)</span>
                                            </span>
                                        @endforeach
                                        @if($job->rows->count() > 3)
                                            <span class="text-[10px] text-muted self-center">+{{ $job->rows->count() - 3 }} more</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-semibold text-accent tabular-nums whitespace-nowrap">{{ number_format($jobPackets) }} pkts</td>
                                <td class="border border-line px-3 py-2.5 text-right text-muted tabular-nums whitespace-nowrap">{{ $jobDozens }} doz</td>
                                <td class="border border-line px-3 py-2.5 text-right font-bold text-ink tabular-nums whitespace-nowrap">{{ number_format($jobPieces) }} pcs</td>
                                <td class="border border-line px-3 py-2.5 text-xs text-muted max-w-[180px] truncate">{{ $job->notes ?: '—' }}</td>
                                <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('packing-jobs.edit', $job) }}" class="btn btn-secondary btn-xs">এডিট</a>
                                        <a href="{{ route('packing-jobs.show', $job) }}" class="btn btn-secondary btn-xs">দেখুন</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="border border-line px-4 py-8 text-center text-muted">
                                    কোনো প্যাকিং এন্ট্রি নেই · No packing jobs recorded yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-raised/90 font-bold text-ink">
                            <td colspan="4" class="border border-line px-3 py-3 text-right">সর্বমোট · Total</td>
                            <td class="border border-line px-3 py-3 text-right text-accent tabular-nums">{{ number_format($totalPackets) }} pkts</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $totalDozens }} doz</td>
                            <td class="border border-line px-3 py-3 text-right tabular-nums">{{ number_format($totalPieces) }} pcs</td>
                            <td colspan="2" class="border border-line px-3 py-3"></td>
                        </tr>
                    </tfoot>
                </table>

                @if($jobs->hasPages())
                    <div class="px-4 py-3 border-t border-line">
                        {{ $jobs->links() }}
                    </div>
                @endif
            </div>

            {{-- TAB 2: PACKING MATERIALS --}}
            <div x-show="tab === 'materials'" x-cloak class="p-4">
                <div class="grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
                    @forelse($materialsSummary as $mat)
                        <div class="rounded-lg border p-3 {{ $mat['is_low'] ? 'border-rose-300 bg-rose-50/40' : 'border-line bg-raised/40' }}">
                            <div class="flex items-center justify-between text-[10px] font-semibold text-muted uppercase tracking-wider">
                                <span>{{ str_replace('_', ' ', $mat['category']) }}</span>
                                @if($mat['size_code'])
                                    <span class="bg-[#e4e7ec] text-ink font-bold px-1.5 py-0.5 rounded text-[10px]">{{ $mat['size_code'] }}</span>
                                @endif
                            </div>
                            <strong class="block text-xs font-semibold text-ink mt-1 truncate" title="{{ $mat['name'] }}">{{ $mat['name'] }}</strong>
                            <div class="text-sm font-bold mt-1 {{ $mat['is_low'] ? 'text-rose-700' : 'text-ink' }}">
                                {{ number_format((float)$mat['balance']) }} <small class="text-[10px] font-normal text-muted">{{ $mat['unit'] }}</small>
                            </div>
                            <div class="mt-2 flex items-center justify-between gap-2 pt-2 border-t border-line/60">
                                @if($mat['is_low'])
                                    <span class="text-[10px] text-rose-600 font-semibold">কম আছে (&lt; {{ $mat['min_stock_alert'] }})</span>
                                @else
                                    <span></span>
                                @endif
                                <a href="{{ route('packing-materials.edit', $mat['id']) }}" class="btn btn-secondary btn-xs">এডিট · Edit</a>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center text-muted py-8 text-sm">
                            কোনো প্যাকিং সামগ্রী নেই · No packing materials registered yet.
                            <div class="mt-2">
                                <a class="link font-semibold" href="{{ route('packing-materials.create') }}">+ সামগ্রী যোগ করুন · Add packing materials</a>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
