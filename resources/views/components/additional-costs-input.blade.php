@props([
    'items' => [],
    'presets' => ['Carrying Cost', 'Labour Cost'],
    'title' => 'অতিরিক্ত খরচ · Additional Costs (Optional)',
    'subtitle' => 'গাড়ি ভাড়া, লেবার বা অন্যান্য খরচ যোগ করুন · Add carrying, labour, or other costs.',
    'currency' => null,
    'compact' => false,
])

@php
    $currencyLabel = $currency ?? \App\Models\Setting::getValue('currency_label', '৳');
    $initialItems = old('additional_costs', $items ?? []);
    if (! is_array($initialItems)) {
        $initialItems = [];
    }
    $cleanItems = [];
    foreach ($initialItems as $row) {
        if (is_array($row) && (trim((string) ($row['label'] ?? '')) !== '' || trim((string) ($row['amount'] ?? '')) !== '')) {
            $cleanItems[] = [
                'label' => (string) ($row['label'] ?? ''),
                'amount' => (string) ($row['amount'] ?? ''),
            ];
        }
    }
@endphp

<div
    x-data="{
        open: @js(count($cleanItems) > 0),
        items: @js($cleanItems),
        presets: @js($presets),
        addItem(label = '') {
            this.open = true;
            this.items.push({ label: label, amount: '' });
        },
        removeItem(index) {
            this.items.splice(index, 1);
        },
        get total() {
            return this.items.reduce((sum, item) => {
                const n = parseFloat(item.amount);
                return sum + (isNaN(n) || n < 0 ? 0 : n);
            }, 0);
        }
    }"
    class="{{ $compact ? 'rounded-lg border border-line bg-surface/80 p-3' : 'rounded-xl border border-line bg-canvas/40 p-4' }}"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <button type="button" @click="open = !open" class="flex items-center gap-2 text-left">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-md border border-line bg-surface text-xs font-bold text-ink" x-text="open ? '−' : '+'"></span>
            <span>
                <span class="block {{ $compact ? 'text-xs' : 'text-sm' }} font-semibold text-ink">{{ $title }}</span>
                @unless($compact)
                    <span class="block text-[11px] text-muted">{{ $subtitle }}</span>
                @endunless
            </span>
        </button>

        <div class="flex flex-wrap items-center gap-1.5">
            <span x-show="total > 0" x-cloak class="pill text-xs font-bold text-accent">
                Total: {{ $currencyLabel }} <span x-text="total.toFixed(2)"></span>
            </span>
            <template x-for="preset in presets" :key="preset">
                <button
                    type="button"
                    @click="addItem(preset)"
                    class="rounded-md border border-line bg-surface px-2 py-1 text-[11px] font-medium text-ink transition hover:border-accent hover:bg-accent-soft hover:text-accent"
                    x-text="'+ ' + preset"
                ></button>
            </template>
            <button
                type="button"
                @click="addItem('')"
                class="rounded-md border border-dashed border-accent-line bg-accent-soft/40 px-2 py-1 text-[11px] font-semibold text-accent transition hover:bg-accent-soft"
            >
                + Custom
            </button>
        </div>
    </div>

    <div x-show="open" x-cloak class="mt-3 space-y-2 border-t border-line/70 pt-3">
        <template x-if="items.length === 0">
            <p class="text-xs text-muted">উপরের বাটনে ক্লিক করে খরচ যোগ করুন · Click a preset or + Custom above to add a cost.</p>
        </template>

        <template x-for="(item, idx) in items" :key="idx">
            <div class="grid gap-2 sm:grid-cols-[1fr_10rem_auto] items-center">
                <input
                    type="text"
                    :name="`additional_costs[${idx}][label]`"
                    x-model="item.label"
                    placeholder="খরচের নাম · e.g. Carrying Cost, Labour Cost, Broker Cost"
                    maxlength="120"
                    class="text-xs"
                >
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-muted">{{ $currencyLabel }}</span>
                    <input
                        type="number"
                        step="0.01"
                        min="0"
                        :name="`additional_costs[${idx}][amount]`"
                        x-model="item.amount"
                        placeholder="0.00"
                        class="w-full text-right font-mono text-xs font-semibold"
                    >
                </div>
                <button
                    type="button"
                    @click="removeItem(idx)"
                    class="btn btn-secondary btn-xs text-danger hover:bg-danger-soft"
                    aria-label="Remove cost row"
                >
                    &times;
                </button>
            </div>
        </template>
    </div>
</div>
