<x-app-layout>
    <div x-data="{
        active: null,
        workflow: @js($workflow ?? request('workflow', 'sando')),
        setWorkflow(w) {
            this.workflow = w;
            this.active = null;
            const url = new URL(window.location);
            url.searchParams.set('workflow', w);
            url.searchParams.delete('step');
            window.history.replaceState({}, '', url);
        }
    }" class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink">সুইং · আয়রন খাতা</h1>
            <p class="text-xs text-muted">Sewing · Iron — স্টেশন বাছাই করে কাজের হিসাব লিখুন।</p>
        </div>
        <a class="btn btn-primary"
           href="{{ ($workflow ?? 'sando') === 'underpants' ? route('sewing-jobs.create', ['step' => $underpantsSteps[0]['key'] ?? 'ol_crotch', 'workflow' => 'underpants']) : route('sewing-jobs.create', ['step' => 'fold', 'workflow' => 'sando']) }}"
           :href="workflow === 'underpants' ? '{{ route('sewing-jobs.create', ['step' => $underpantsSteps[0]['key'] ?? 'ol_crotch', 'workflow' => 'underpants']) }}' : '{{ route('sewing-jobs.create', ['step' => 'fold', 'workflow' => 'sando']) }}'">
            <x-icon name="plus" class="h-4 w-4"/>
            নতুন সুইং · Add Sewing
        </a>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2.5">
        <div class="stage-tabs">
            <a href="{{ ($workflow ?? 'sando') === 'underpants' ? route('cutting.cutting.index') : route('cutting.body.index') }}"
               :href="workflow === 'underpants' ? '{{ route('cutting.cutting.index') }}' : '{{ route('cutting.body.index') }}'"
               class="stage-tab">
                <span class="stage-tab-num">১</span><span>কাটিং</span><span class="stage-tab-sub">Cutting</span>
            </a>
            <span class="stage-tab is-active">
                <span class="stage-tab-num">২</span><span>সুইং · আয়রন</span><span class="stage-tab-sub">Sewing · Iron</span>
            </span>
        </div>
        <div class="stage-tabs" role="group" aria-label="পণ্য মোড · Product mode">
            <button type="button" class="stage-tab" :class="workflow === 'sando' ? 'is-active' : ''" @click="setWorkflow('sando')">
                <span>স্যান্ডো (গেঞ্জি)</span><span class="stage-tab-sub">Sando (Undershirt)</span>
            </button>
            <button type="button" class="stage-tab" :class="workflow === 'underpants' ? 'is-active' : ''" @click="setWorkflow('underpants')">
                <span>আন্ডারপ্যান্টস (বক্সার)</span><span class="stage-tab-sub">Underpants (Boxer / Underwear)</span>
            </button>
        </div>
    </div>
    <section class="sewing-station-board">
        <div class="sewing-station-board-heading flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="sewing-eyebrow">কাজের ধাপ · Production flow</div>
                <h2>স্টেশন বাছাই করুন · Choose a sewing station</h2>
            </div>
            <span class="cutting-flow-label hidden md:inline-flex" x-text="workflow === 'sando' ? 'স্যান্ডো · Sando (Undershirt)' : 'আন্ডারপ্যান্টস · Underpants (Boxer / Underwear)'"></span>
        </div>
        <div class="sewing-station-grid" x-show="workflow === 'sando'">
            @foreach($steps as $step)
                <button type="button" class="sewing-station-card" :class="active === '{{ $step['key'] }}' ? 'active' : ''" @click="active = active === '{{ $step['key'] }}' ? null : '{{ $step['key'] }}'">
                    <span class="sewing-station-number">{{ $loop->iteration }}</span>
                    <strong class="truncate text-xs">{{ $step['label'] }}</strong>
                    <b class="sewing-station-action" x-text="active === '{{ $step['key'] }}' ? 'বন্ধ ↑' : 'খুলুন →'"></b>
                </button>
            @endforeach
        </div>
        @php
            $underpantsGroupedStations = [
                'over_lock' => [
                    'title' => '১. ওভারলক · Over Lock',
                    'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'card_border' => 'border-l-4 border-l-emerald-500',
                    'items' => collect($underpantsSteps)->where('group', 'over_lock')->values(),
                ],
                'lock' => [
                    'title' => '২. লক (ইলাস্টিক সহ) · Lock (incl. Elastic)',
                    'badge_class' => 'bg-blue-100 text-blue-800 border-blue-200',
                    'card_border' => 'border-l-4 border-l-blue-500',
                    'items' => collect($underpantsSteps)->whereIn('group', ['lock', 'elastic_join'])->values(),
                ],
                'qc' => [
                    'title' => '৩. কিউসি ও আয়রন · QC & Iron',
                    'badge_class' => 'bg-amber-100 text-amber-800 border-amber-200',
                    'card_border' => 'border-l-4 border-l-amber-500',
                    'items' => collect($underpantsSteps)->where('group', 'qc')->values(),
                ],
            ];
            $underpantsStepNumber = 0;
        @endphp
        <div x-show="workflow === 'underpants'" x-cloak class="space-y-3 mt-2">
            @foreach($underpantsGroupedStations as $groupKey => $groupInfo)
                @if($groupInfo['items']->isNotEmpty())
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $groupInfo['badge_class'] }}">
                                {{ $groupInfo['title'] }}
                            </span>
                        </div>
                        <div class="sewing-station-grid">
                            @foreach($groupInfo['items'] as $step)
                                @php $underpantsStepNumber++; @endphp
                                <button type="button" class="sewing-station-card {{ $groupInfo['card_border'] }}" :class="active === '{{ $step['key'] }}' ? 'active' : ''" @click="active = active === '{{ $step['key'] }}' ? null : '{{ $step['key'] }}'">
                                    <span class="sewing-station-number">{{ $underpantsStepNumber }}</span>
                                    <strong class="truncate text-xs">{{ $step['label'] }}</strong>
                                    <b class="sewing-station-action" x-text="active === '{{ $step['key'] }}' ? 'বন্ধ ↑' : 'খুলুন →'"></b>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        <div class="sewing-inline-stations">
            @foreach($steps as $step)
                <section x-show="workflow === 'sando' && active === '{{ $step['key'] }}'" x-cloak class="sewing-inline-station">
                    @include('sewing._station', $sandoStationPanels[$step['key']])
                </section>
            @endforeach
            @foreach($underpantsSteps as $step)
                <section x-show="workflow === 'underpants' && active === '{{ $step['key'] }}'" x-cloak class="sewing-inline-station">
                    @include('sewing._station', $underpantsStationPanels[$step['key']])
                </section>
            @endforeach
        </div>
    </section>

    <section class="panel overflow-hidden" x-show="active === null" x-cloak>
        <div class="px-4 py-3 border-b border-line flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-ink">সুইং হিসাব · Sewing Ledger (<span x-text="workflow === 'sando' ? 'স্যান্ডো · Sando' : 'আন্ডারপ্যান্টস · Underpants'"></span>)</h2>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="workflow" :value="workflow">
                <input type="date" name="from" value="{{ request('from') }}" aria-label="From" class="text-xs py-1 px-2 border border-line rounded-lg">
                <span class="text-xs text-muted">-</span>
                <input type="date" name="to" value="{{ request('to') }}" aria-label="To" class="text-xs py-1 px-2 border border-line rounded-lg">
                <select name="staff_id" class="text-xs py-1 px-2 border border-line rounded-lg">
                    <option value="">সব অপারেটর · All operators</option>
                    @foreach($staffs as $staff)
                        <option value="{{ $staff->id }}" @selected(request('staff_id') == $staff->id)>{{ $staff->name }}</option>
                    @endforeach
                </select>
                <select name="lot_id" x-show="workflow === 'sando'" :disabled="workflow !== 'sando'" class="text-xs py-1 px-2 border border-line rounded-lg">
                    <option value="">সব লট · All lots</option>
                    @foreach($sandoLots as $lot)
                        <option value="{{ $lot->id }}" @selected(request('lot_id') == $lot->id)>{{ $lot->lot_number }}</option>
                    @endforeach
                </select>
                <select name="lot_id" x-show="workflow === 'underpants'" :disabled="workflow !== 'underpants'" x-cloak class="text-xs py-1 px-2 border border-line rounded-lg">
                    <option value="">সব লট · All lots</option>
                    @foreach($underpantsLots as $lot)
                        <option value="{{ $lot->id }}" @selected(request('lot_id') == $lot->id)>{{ $lot->lot_number }}</option>
                    @endforeach
                </select>
                <button class="btn btn-secondary btn-xs">খুঁজুন · Filter</button>
            </form>
        </div>

        @php
            $fmtDoz = function (string|int|float $pcs): string {
                $total = (int) round((float) $pcs);
                $doz = intdiv($total, 12);
                $rem = $total % 12;

                return number_format($doz).' doz'.($rem > 0 ? ' + '.$rem.' pc' : '');
            };
        @endphp

        {{-- Sando Ledger Table --}}
        <div x-show="workflow === 'sando'" class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">স্টেশন · Station</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ডজন · Dozens</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">মোট পিস · Pieces</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ব্যাচ · Batches</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">এন্ট্রি · Entries</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">পাস / অল্টার / বাতিল · QC</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($steps as $step)
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40 cursor-pointer" @click="active = '{{ $step['key'] }}'">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $loop->iteration }}</td>
                            <td class="border border-line px-3 py-2.5 font-semibold text-ink">{{ $step['label'] }}</td>
                            <td class="border border-line px-3 py-2.5 text-right font-semibold text-accent tabular-nums">{{ $fmtDoz($sandoOverview[$step['key']]['pieces']) }}</td>
                            <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums">{{ number_format((int) $sandoOverview[$step['key']]['pieces']) }} pcs</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ $sandoOverview[$step['key']]['batches'] }}</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ $sandoOverview[$step['key']]['executions'] }}</td>
                            <td class="border border-line px-3 py-2.5 text-right text-xs tabular-nums">
                                @if(in_array($step['key'], ['qc_phase_1', 'qc_phase_2'], true))
                                    <span class="text-emerald-700 font-semibold">পাস: {{ number_format((int) $sandoOverview[$step['key']]['passed_pieces']) }} ({{ $fmtDoz($sandoOverview[$step['key']]['passed_pieces']) }})</span> ·
                                    <span class="text-blue-700">অল্টার: {{ \App\Support\Decimal::display((string) $sandoOverview[$step['key']]['altered'], 0, true) }}</span> ·
                                    <span class="text-rose-700">বাতিল: {{ \App\Support\Decimal::display((string) $sandoOverview[$step['key']]['rejected'], 0, true) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-raised/90 font-bold text-ink">
                        <td colspan="2" class="border border-line px-3 py-3 text-right">সর্বমোট · Summary</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums text-emerald-700">Final QC passed: {{ $fmtDoz($sandoKpis['final_passed']) }}</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums text-emerald-700">{{ number_format((int) $sandoKpis['final_passed']) }} pcs</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $sandoKpis['batches'] }}</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $sandoKpis['handoffs'] }}</td>
                        <td class="border border-line px-3 py-3 text-right text-xs tabular-nums">
                            <span class="text-blue-700">অল্টার · Total altered: {{ \App\Support\Decimal::display((string) $sandoKpis['altered'], 0, true) }}</span> ·
                            <span class="text-rose-700">বাতিল · Total rejected: {{ \App\Support\Decimal::display((string) $sandoKpis['rejected'], 0, true) }}</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Underpants Ledger Table --}}
        <div x-show="workflow === 'underpants'" x-cloak class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                        <th class="border border-line px-3 py-2.5 text-left font-semibold">স্টেশন · Station</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ডজন · Dozens</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">মোট পিস · Pieces</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">ব্যাচ · Batches</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">এন্ট্রি · Entries</th>
                        <th class="border border-line px-3 py-2.5 text-right font-semibold">পাস / অল্টার / বাতিল · QC</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($underpantsSteps as $step)
                        @php
                            $grp = $step['group'] ?? 'lock';
                            $grpBadge = match ($grp) {
                                'over_lock' => ['label' => 'ওভারলক · Over Lock', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
                                'qc' => ['label' => 'কিউসি · QC / Iron', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
                                default => ['label' => 'লক · Lock', 'class' => 'bg-blue-100 text-blue-800 border-blue-200'],
                            };
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40 cursor-pointer" @click="active = '{{ $step['key'] }}'">
                            <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $loop->iteration }}</td>
                            <td class="border border-line px-3 py-2.5 font-semibold text-ink">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span>{{ $step['label'] }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $grpBadge['class'] }}">{{ $grpBadge['label'] }}</span>
                                </div>
                            </td>
                            <td class="border border-line px-3 py-2.5 text-right font-semibold text-accent tabular-nums">{{ $fmtDoz($underpantsOverview[$step['key']]['pieces']) }}</td>
                            <td class="border border-line px-3 py-2.5 text-right font-semibold tabular-nums">{{ number_format((int) $underpantsOverview[$step['key']]['pieces']) }} pcs</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ $underpantsOverview[$step['key']]['batches'] }}</td>
                            <td class="border border-line px-3 py-2.5 text-right tabular-nums">{{ $underpantsOverview[$step['key']]['executions'] }}</td>
                            <td class="border border-line px-3 py-2.5 text-right text-xs tabular-nums">
                                @if(in_array($step['key'], ['qc_phase_1', 'qc_phase_2'], true))
                                    <span class="text-emerald-700 font-semibold">পাস: {{ number_format((int) $underpantsOverview[$step['key']]['passed_pieces']) }} ({{ $fmtDoz($underpantsOverview[$step['key']]['passed_pieces']) }})</span> ·
                                    <span class="text-blue-700">অল্টার: {{ \App\Support\Decimal::display((string) $underpantsOverview[$step['key']]['altered'], 0, true) }}</span> ·
                                    <span class="text-rose-700">বাতিল: {{ \App\Support\Decimal::display((string) $underpantsOverview[$step['key']]['rejected'], 0, true) }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-raised/90 font-bold text-ink">
                        <td colspan="2" class="border border-line px-3 py-3 text-right">সর্বমোট · Summary</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums text-emerald-700">Final QC passed: {{ $fmtDoz($underpantsKpis['final_passed']) }}</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums text-emerald-700">{{ number_format((int) $underpantsKpis['final_passed']) }} pcs</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $underpantsKpis['batches'] }}</td>
                        <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $underpantsKpis['handoffs'] }}</td>
                        <td class="border border-line px-3 py-3 text-right text-xs tabular-nums">
                            <span class="text-blue-700">অল্টার · Total altered: {{ \App\Support\Decimal::display((string) $underpantsKpis['altered'], 0, true) }}</span> ·
                            <span class="text-rose-700">বাতিল · Total rejected: {{ \App\Support\Decimal::display((string) $underpantsKpis['rejected'], 0, true) }}</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    </div>
</x-app-layout>