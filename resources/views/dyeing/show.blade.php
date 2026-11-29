<x-app-layout>
<x-slot name="header"><x-page-heading :title="$job->lot->lot_number.' · ডাইং খাতা'" :subtitle="'তারিখ · Entry '.$job->entry_date->format('d/m/y').' · ফেরত · Return '.($job->return_date?->format('d/m/y') ?? 'বাকি · pending')"><a class="btn btn-secondary" href="{{ route('dyeing-jobs.edit',$job) }}">এডিট · Edit</a><a class="btn btn-primary" href="{{ route('lots.show',$job->lot) }}">লট ট্রেস · Lot trace ↗</a></x-page-heading></x-slot>
<div class="mb-4 flex flex-wrap gap-2">
    @if($job->rate_per_kg !== null)
        <span class="pill bg-accent-soft text-accent border-accent-line font-semibold">লট ডাইং রেট · Rate: {{ $currency ?? '৳' }}{{ number_format((float)$job->rate_per_kg, 2) }}/kg ({{ $currency ?? '৳' }}{{ number_format((float)$job->rate_per_kg * 0.45359237, 2) }}/lb)</span>
    @else
        <span class="pill">ডাইং রেট · Default rate</span>
    @endif
</div>
<div class="mb-4"><x-company-contacts :company="$job->company"/></div>
@if($job->sources->isNotEmpty())
<div class="panel mb-4 p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
        <h3 class="text-sm font-semibold text-ink">মার্জ করা নিটিং লট · Source Knitting Lots</h3>
        <span class="hint">{{ $job->sources->pluck('source_lot_id')->unique()->count() }} lots merged</span>
    </div>
    <div class="flex flex-wrap gap-2">
        @foreach($job->sources->groupBy('source_lot_id') as $sourceRows)
            @php $sLot = $sourceRows->first()->sourceLot; @endphp
            @if($sLot)
                <a href="{{ route('lots.show', $sLot) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-canvas/60 px-3 py-1.5 text-xs hover:border-accent">
                    <span class="font-mono font-bold text-ink">{{ $sLot->lot_number }}</span>
                    <span class="text-muted">({{ \App\Support\Decimal::scale(\App\Support\Decimal::sum($sourceRows->pluck('given_fabric_kg'))) }} kg)</span>
                </a>
            @endif
        @endforeach
    </div>
</div>
@endif
<x-dyeing-tables :job="$job"/>
@if($job->notes)<div class="panel mt-4 p-5"><h2 class="mb-2">নোট · Notes</h2><p class="whitespace-pre-line text-muted">{{ $job->notes }}</p></div>@endif
</x-app-layout>