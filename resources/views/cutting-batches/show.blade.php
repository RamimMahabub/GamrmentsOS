<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">কাটিং ব্যাচ · {{ $summary['batch'] }}</h1>
                <p class="text-xs text-muted">
                    {{ $summary['product'] === 'underpants' ? 'আন্ডারপ্যান্টস · Underpants' : 'স্যান্ডো · Sando' }}
                    &middot; কাটিং তারিখ: {{ $summary['cutting_date']?->format('d/m/y') }}
                </p>
            </div>
            <a class="btn btn-secondary" href="{{ route('cutting-batches.index') }}">&larr; সব ব্যাচ · Back</a>
        </div>
    </x-slot>

    @php
        $cuttingDate = $summary['cutting_date'];
        $offset = function ($date) use ($cuttingDate): string {
            if (! $cuttingDate) {
                return '';
            }
            $days = (int) $cuttingDate->diffInDays($date, false);

            return ($days >= 0 ? '+' : '').$days.'d';
        };
        $label = fn (string $step): string => strtoupper(str_replace('_', ' ', $step));
        $fmtDoz = static function (int $pcs): string {
            if ($pcs <= 0) {
                return '0 doz';
            }
            $doz = intdiv($pcs, 12);
            $rem = $pcs % 12;

            return $rem > 0 ? number_format($doz).' doz + '.$rem.' pc' : number_format($doz).' doz';
        };
    @endphp

    {{-- Top Summary Strip --}}
    <section class="panel p-4 mb-4">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-line bg-canvas/40 p-3">
                <div class="text-[11px] font-semibold text-muted">লট নম্বর · Lot(s)</div>
                <div class="mt-1 font-mono text-base font-bold text-ink">{{ implode(', ', $summary['lots']) }}</div>
            </div>
            <div class="rounded-xl border border-line bg-canvas/40 p-3">
                <div class="text-[11px] font-semibold text-muted">মোট কাটিং · Cut</div>
                <div class="mt-1 text-base font-extrabold text-ink">{{ $fmtDoz((int) $summary['cut_pieces']) }}</div>
                <div class="text-xs text-muted">{{ number_format((int) $summary['cut_pieces']) }} pcs</div>
            </div>
            @if($summary['product'] === 'sando')
                <div class="rounded-xl border border-line bg-canvas/40 p-3">
                    <div class="text-[11px] font-semibold text-muted">নেক কাটিং · Neck</div>
                    <div class="mt-1 text-base font-extrabold text-ink">{{ $fmtDoz((int) $summary['neck_pieces']) }}</div>
                    <div class="text-xs text-muted">{{ number_format((int) $summary['neck_pieces']) }} pcs</div>
                </div>
            @endif
            <div class="rounded-xl border border-line bg-canvas/40 p-3">
                <div class="text-[11px] font-semibold text-muted">মোট প্যাকিং · Packed</div>
                <div class="mt-1 text-base font-extrabold text-accent">{{ $fmtDoz((int) $summary['packing']['pieces']) }}</div>
                <div class="text-xs text-muted">{{ number_format((int) $summary['packing']['pieces']) }} pcs</div>
            </div>
        </div>
    </section>

    {{-- Stage Timeline --}}
    <section class="panel overflow-hidden mb-4">
        <div class="panel-head bg-canvas/40">
            <div>
                <h2>ধাপ অনুযায়ী কাজের হিসাব · Stage Timeline</h2>
                <span class="hint">কাটিংয়ের তারিখ থেকে প্রতিটি ধাপে কত দিন লেগেছে</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="border border-line px-3 py-2 text-left font-semibold">ধাপ · Stage</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">ডজন · Dozens</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">পিস · Pieces</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">অল্টার · Altered</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">বাতিল · Rejected</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">শুরু · First day</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">শেষ · Last day</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="even:bg-canvas/40">
                        <td class="border border-line px-3 py-2 font-bold text-ink">কাটিং · CUTTING</td>
                        <td class="border border-line px-3 py-2 text-right font-semibold tabular-nums">{{ $fmtDoz((int) $summary['cut_pieces']) }}</td>
                        <td class="border border-line px-3 py-2 text-right tabular-nums">{{ number_format((int) $summary['cut_pieces']) }}</td>
                        <td class="border border-line px-3 py-2 text-right text-muted">—</td>
                        <td class="border border-line px-3 py-2 text-right text-muted">—</td>
                        <td class="border border-line px-3 py-2 tabular-nums">{{ $cuttingDate?->format('d/m/y') }}</td>
                        <td class="border border-line px-3 py-2 tabular-nums">{{ $cuttingDate?->format('d/m/y') }}</td>
                    </tr>
                    @if($summary['product'] === 'sando')
                        @php $neck = $summary['neck'] ?? null; @endphp
                        <tr class="even:bg-canvas/40">
                            <td class="border border-line px-3 py-2 font-bold text-ink">নেক কাটিং · NECK CUTTING</td>
                            <td class="border border-line px-3 py-2 text-right font-semibold tabular-nums">{{ $neck && $neck['first'] ? $fmtDoz((int) $neck['pieces']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums">{{ $neck && $neck['first'] ? number_format((int) $neck['pieces']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right text-muted">—</td>
                            <td class="border border-line px-3 py-2 text-right text-muted">—</td>
                            <td class="border border-line px-3 py-2 tabular-nums">{{ $neck && $neck['first'] ? $neck['first']->format('d/m/y').' ('.$offset($neck['first']).')' : '—' }}</td>
                            <td class="border border-line px-3 py-2 tabular-nums">{{ $neck && $neck['last'] ? $neck['last']->format('d/m/y').' ('.$offset($neck['last']).')' : '—' }}</td>
                        </tr>
                    @endif
                    @foreach($summary['flow'] as $step)
                        @php $stage = $summary['stages'][$step] ?? null; @endphp
                        <tr class="even:bg-canvas/40">
                            <td class="border border-line px-3 py-2 font-semibold text-ink">{{ $label($step) }}</td>
                            <td class="border border-line px-3 py-2 text-right font-semibold tabular-nums">{{ $stage ? $fmtDoz((int) $stage['pieces']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums">{{ $stage ? number_format((int) $stage['pieces']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums text-blue-700">{{ $stage ? number_format((int) $stage['altered']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums {{ ($stage['rejected'] ?? 0) > 0 ? 'text-rose-700 font-semibold' : 'text-muted' }}">{{ $stage ? number_format((int) $stage['rejected']) : '—' }}</td>
                            <td class="border border-line px-3 py-2 tabular-nums">{{ $stage ? $stage['first']->format('d/m/y').' ('.$offset($stage['first']).')' : '—' }}</td>
                            <td class="border border-line px-3 py-2 tabular-nums">{{ $stage ? $stage['last']->format('d/m/y').' ('.$offset($stage['last']).')' : '—' }}</td>
                        </tr>
                    @endforeach
                    @php $packing = $summary['packing']; @endphp
                    <tr class="bg-accent-soft/30">
                        <td class="border border-line px-3 py-2 font-bold text-ink">প্যাকিং · PACKING</td>
                        <td class="border border-line px-3 py-2 text-right font-bold tabular-nums text-accent">{{ $packing['first'] ? $fmtDoz((int) $packing['pieces']) : '—' }}</td>
                        <td class="border border-line px-3 py-2 text-right font-bold tabular-nums">{{ $packing['first'] ? number_format((int) $packing['pieces']) : '—' }}</td>
                        <td class="border border-line px-3 py-2 text-right text-muted">—</td>
                        <td class="border border-line px-3 py-2 text-right tabular-nums {{ ($packing['rejected'] ?? 0) > 0 ? 'text-rose-700 font-semibold' : 'text-muted' }}">{{ $packing['first'] ? number_format((int) $packing['rejected']) : '—' }}</td>
                        <td class="border border-line px-3 py-2 tabular-nums">{{ $packing['first'] ? $packing['first']->format('d/m/y').' ('.$offset($packing['first']).')' : '—' }}</td>
                        <td class="border border-line px-3 py-2 tabular-nums">{{ $packing['last'] ? $packing['last']->format('d/m/y').' ('.$offset($packing['last']).')' : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- Cutting Entries --}}
    <section class="panel overflow-hidden mb-4">
        <div class="panel-head bg-canvas/40"><h2>কাটিং এন্ট্রি · Cutting Entries</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="border border-line px-3 py-2 text-left font-semibold">ধরন · Type</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">তারিখ · Date</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">কাটিং মাস্টার · Staff</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">লট · Lot</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">রঙ ও ডায়া · Color / DIA</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">পরিমাণ · Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($cuttingRows as $row)
                        @php $pcs = (int) \App\Support\CuttingQuantity::pieces($row); @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2">{{ ucfirst($row->cutting_type) }}</td>
                            <td class="border border-line px-3 py-2 tabular-nums"><a class="link" href="{{ route('cutting.'.$row->cutting_type.'.show', $row->job) }}">{{ $row->job->cutting_date->format('d/m/y') }}</a></td>
                            <td class="border border-line px-3 py-2 font-medium">{{ $row->job->staff->name }}</td>
                            <td class="border border-line px-3 py-2 font-mono"><a class="link" href="{{ route('lots.show', $row->lot_id) }}">{{ $row->lot->lot_number }}</a></td>
                            <td class="border border-line px-3 py-2">{{ $row->color }} · DIA {{ $row->dia }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums">
                                <span class="font-semibold text-ink">{{ $fmtDoz($pcs) }}</span>
                                <span class="text-xs text-muted">({{ number_format($pcs) }} pcs)</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Sewing, QC & Iron --}}
    <section class="panel overflow-hidden mb-4">
        <div class="panel-head bg-canvas/40"><h2>সুইং, কিউসি ও আয়রন · Sewing, QC &amp; Iron</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="border border-line px-3 py-2 text-left font-semibold">তারিখ · Date</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">স্টেশন · Step</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">কর্মী · Staff</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">রঙ ও ডায়া · Color / DIA</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">পরিমাণ · Qty</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">অল্টার · Altered</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">বাতিল · Rejected</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sewingRows as $row)
                        @php
                            $step = $row->stage_data['step'] ?? $row->job->current_step;
                            $isQc = in_array($step, ['qc_phase_1', 'qc_phase_2'], true);
                            $pcs = (int) ($row->stage_data['total_pieces'] ?? 0);
                        @endphp
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2 tabular-nums"><a class="link" href="{{ route('sewing-jobs.show', $row->job) }}">{{ $row->job->sewing_date->format('d/m/y') }}</a> <span class="hint">({{ $offset($row->job->sewing_date) }})</span></td>
                            <td class="border border-line px-3 py-2 font-semibold">{{ $label($step) }}</td>
                            <td class="border border-line px-3 py-2">{{ $row->job->staff->name }}</td>
                            <td class="border border-line px-3 py-2">{{ $row->color }} · DIA {{ $row->dia }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums">
                                <span class="font-semibold text-ink">{{ $fmtDoz($pcs) }}</span>
                                <span class="text-xs text-muted">({{ number_format($pcs) }} pcs)</span>
                            </td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums text-blue-700">{{ $isQc ? number_format((int) $row->{$step.'_altered_pieces'}) : '—' }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums text-rose-700">{{ $isQc ? number_format((int) $row->{$step.'_rejected_pieces'}) : ($step === 'neck_finishing' ? number_format((int) $row->rejected_pieces) : '—') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="border border-line px-4 py-6 text-center text-muted">এখনো সুইং শুরু হয়নি · Nothing has left cutting for sewing yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Packing Entries --}}
    <section class="panel overflow-hidden">
        <div class="panel-head bg-canvas/40"><h2>প্যাকিং এন্ট্রি · Packing Entries</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="bg-raised/80 text-ink">
                        <th class="border border-line px-3 py-2 text-left font-semibold">তারিখ · Date</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">কর্মী · Staff</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">রঙ ও ডায়া · Color / DIA</th>
                        <th class="border border-line px-3 py-2 text-left font-semibold">সাইজ · Size</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">প্যাকিং · Packed</th>
                        <th class="border border-line px-3 py-2 text-right font-semibold">বাতিল · Rejected</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($packingRows as $row)
                        <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                            <td class="border border-line px-3 py-2 tabular-nums"><a class="link" href="{{ route('packing-jobs.show', $row->job) }}">{{ $row->job->packing_date->format('d/m/y') }}</a> <span class="hint">({{ $offset($row->job->packing_date) }})</span></td>
                            <td class="border border-line px-3 py-2">{{ $row->job->staff->name }}</td>
                            <td class="border border-line px-3 py-2">{{ $row->color }} · DIA {{ $row->dia }}</td>
                            <td class="border border-line px-3 py-2 font-semibold">{{ $row->size }}</td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums">
                                <span class="font-semibold text-accent">{{ $fmtDoz((int) $row->total_pieces) }}</span>
                                <span class="text-xs text-muted">({{ number_format((int) $row->total_pieces) }} pcs)</span>
                            </td>
                            <td class="border border-line px-3 py-2 text-right tabular-nums text-rose-700">{{ number_format((int) $row->rejected_pieces) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="border border-line px-4 py-6 text-center text-muted">এখনো প্যাকিং হয়নি · Nothing packed yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>
