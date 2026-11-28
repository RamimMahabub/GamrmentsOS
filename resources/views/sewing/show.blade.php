<x-app-layout>
    @php
        $jobWorkflow = request('workflow') ?: ($job->rows->first()?->lot?->isUnderpants() ? 'underpants' : 'sando');
    @endphp
    <x-slot name="header"><x-page-heading :title="'সুইং খাতা · '.$job->sewing_date->format('d/m/y')" :subtitle="$job->staff->name"><div class="flex gap-2"><a class="btn btn-secondary" href="{{ route('sewing-jobs.edit', ['sewing_job' => $job, 'workflow' => $jobWorkflow]) }}">এডিট · Edit</a><a class="btn btn-secondary" href="{{ route('sewing-jobs.index', ['workflow' => $jobWorkflow]) }}">পিছনে · Back</a></div></x-page-heading></x-slot>
    <section class="panel overflow-hidden">
        <div class="panel-head">
            <div>
                <h2>{{ strtoupper(str_replace('_', ' ', $job->current_step)) }} handoff · ব্যাচ হিসাব</h2>
            </div>
            <span class="pill">{{ $job->rows->count() }} ব্যাচ · batches</span>
        </div>
        <div class="table-wrap">
            <table class="data-table border-collapse">
                <thead>
                    <tr class="bg-[#f3f5f8]">
                        <th class="border border-line">ক্র:নং</th>
                        <th class="border border-line">লট / রঙ / ডায়া · Lot / Color / DIA</th>
                        <th class="border border-line">ব্যাচ · Components</th>
                        @if(in_array($job->current_step, ['qc_phase_1', 'qc_phase_2'], true))
                            <th class="number border border-line text-emerald-700">পাস · Passed</th>
                            <th class="number border border-line text-blue-700">অল্টার · Altered</th>
                            <th class="number border border-line text-rose-700">বাতিল · Rejected</th>
                        @elseif($job->current_step === 'iron')
                            <th class="number border border-line">আয়রন · Ironed</th>
                        @else
                            <th class="number border border-line">সম্পন্ন · Completed</th>
                            @if($job->current_step === 'neck_finishing')
                                <th class="number border border-line">বাতিল · Rejected</th>
                                <th class="number border border-line">গৃহীত · Accepted</th>
                            @endif
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($job->rows as $rowIndex => $row)
                        @php($step = $job->current_step)
                        <tr class="{{ $rowIndex % 2 === 1 ? 'row-even bg-[#f7f9fc]' : 'bg-white' }}">
                            <td class="border border-line text-center font-mono text-muted">{{ $rowIndex + 1 }}</td>
                            <td class="border border-line">
                                <a class="link font-bold" href="{{ route('lots.show', $row->lot) }}">{{ $row->lot->lot_number }}</a>@if($row->batch_number)<span class="hint block text-[11px]">Batch <a class="link" href="{{ route('cutting-batches.show', ['batch' => $row->batch_number]) }}">{{ $row->batch_number }}</a></span>@endif<br>
                                <span class="hint">{{ $row->color }} · DIA {{ $row->dia }}</span>
                            </td>
                            <td class="border border-line">
                                <span class="hint">Body #{{ $row->source_body_row_id }} · Neck #{{ $row->source_neck_row_id }}</span>
                            </td>
                            @if(in_array($step, ['qc_phase_1', 'qc_phase_2'], true))
                                <td class="number border border-line font-semibold text-emerald-700">
                                    {{ $row->{$step.'_dozens'} }} doz {{ $row->{$step.'_pieces'} }} pc
                                    <span class="hint block text-[11px]">({{ (int) $row->{$step.'_dozens'} * 12 + (int) $row->{$step.'_pieces'} }} pcs)</span>
                                </td>
                                <td class="number border border-line text-blue-700 font-medium">
                                    {{ $row->{$step.'_altered_pieces'} }} pcs
                                </td>
                                <td class="number border border-line text-rose-700 font-medium">
                                    {{ $row->{$step.'_rejected_pieces'} }} pcs
                                </td>
                            @elseif($step === 'iron')
                                <td class="number border border-line font-semibold">
                                    {{ $row->iron_dozens }} doz {{ $row->iron_pieces }} pc
                                    <span class="hint block text-[11px]">({{ (int) $row->iron_dozens * 12 + (int) $row->iron_pieces }} pcs)</span>
                                </td>
                            @else
                                <td class="number border border-line font-semibold">
                                    {{ $row->{$step.'_dozens'} }} doz {{ $row->{$step.'_pieces'} }} pc
                                </td>
                                @if($step === 'neck_finishing')
                                    <td class="number border border-line text-rose-700">{{ $row->rejected_pieces }} pcs</td>
                                    <td class="number border border-line font-semibold">{{ \App\Support\Decimal::scale(\App\Support\Decimal::of($row->neck_finishing_dozens)->multipliedBy(12)->plus($row->neck_finishing_pieces)->minus($row->rejected_pieces)) }} pcs</td>
                                @endif
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-app-layout>