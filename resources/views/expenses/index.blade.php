<x-app-layout>
    <div class="space-y-4">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">কারখানার খরচ · Factory Expenses</h1>
                <p class="text-xs text-muted">ভাড়া, বিদ্যুৎ, গ্যাস, বেতন এবং লটের খরচের হিসাব · Factory Rent, Bills, Salaries &amp; Lot Expenses</p>
            </div>
            <a class="btn btn-primary" href="{{ route('expenses.create') }}">
                <x-icon name="plus" class="h-4 w-4"/>
                নতুন খরচ · Add Expense
            </a>
        </div>

        {{-- Simple Bangla Guide Banner --}}
        <div class="rounded-xl border border-line bg-surface p-3.5 shadow-2xs flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-ink leading-relaxed">
                <strong class="font-bold">সহজ হিসাব নিয়ম · How expenses work:</strong>
                এই মাসের <strong>“সব লটে ভাগ”</strong> খরচগুলো ওই মাসে কাটিং থেকে প্যাকিং পর্যন্ত চলা সব পিসে (স্যান্ডো + আন্ডারপ্যান্টস) সমান হারে ভাগ হয়। আর <strong>“নির্দিষ্ট লটের খরচ”</strong> সরাসরি শুধু ওই লটে যোগ হয়।
            </div>
            <div class="inline-flex items-center gap-2 rounded-lg bg-raised px-3 py-1.5 text-xs">
                <span class="text-muted">চলতি মাসে পিস ({{ $selectedMonth }}):</span>
                <strong class="font-bold text-ink">{{ number_format($activePiecesInMonth) }} pcs</strong>
                <span class="text-line">·</span>
                <span class="text-muted">পিস প্রতি ভাগের হার:</span>
                <strong class="font-bold text-accent">{{ $currency }} {{ number_format((float) $sharedPerPiece, 2) }}/pc</strong>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="panel p-4 border border-line bg-surface">
                <span class="text-[11px] font-semibold text-muted">মোট খরচ · Total ({{ $selectedMonth }})</span>
                <div class="text-lg font-black text-ink mt-1">{{ $currency }} {{ number_format((float) $totalAmount, 2) }}</div>
            </div>
            <div class="panel p-4 border border-line bg-surface">
                <span class="text-[11px] font-semibold text-muted">সব লটে ভাগ · Shared Overhead</span>
                <div class="text-lg font-black text-accent mt-1">{{ $currency }} {{ number_format((float) $sharedAmount, 2) }}</div>
            </div>
            <div class="panel p-4 border border-line bg-surface">
                <span class="text-[11px] font-semibold text-muted">নির্দিষ্ট লটে · Specific Lot</span>
                <div class="text-lg font-black text-ink mt-1">{{ $currency }} {{ number_format((float) $lotSpecificAmount, 2) }}</div>
            </div>
            <div class="panel p-4 border border-line bg-surface">
                <span class="text-[11px] font-semibold text-muted">লটের বাইরে · Not in Lots</span>
                <div class="text-lg font-black text-muted mt-1">{{ $currency }} {{ number_format((float) $unallocatedAmount, 2) }}</div>
            </div>
        </div>

        {{-- Expenses Ledger Table --}}
        <div class="panel overflow-hidden border border-line bg-surface">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-4 py-3">
                <div>
                    <h2 class="text-sm font-bold text-ink">খরচের খাতা · Expense Ledger ({{ date('F Y', strtotime($selectedMonth.'-01')) }})</h2>
                    <span class="text-xs text-muted">{{ $expenses->total() }} টি এন্ট্রি · entries</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('expenses.create') }}" class="stage-add-btn">
                        <span class="stage-add-btn-icon"><x-icon name="plus" class="h-3.5 w-3.5"/></span>
                        <span>নতুন খরচ</span><span class="stage-add-btn-sub">Add Expense</span>
                    </a>

                    <form method="GET" action="{{ route('expenses.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                        <select name="month" aria-label="Month" class="py-1.5 px-2.5 text-xs rounded-lg border border-line bg-surface cursor-pointer font-medium" onchange="this.form.submit()">
                            @foreach($availableMonths as $m)
                                <option value="{{ $m }}" @selected($selectedMonth === $m)>{{ date('F Y', strtotime($m.'-01')) }} ({{ $m }})</option>
                            @endforeach
                        </select>
                        <select name="category" aria-label="Category" class="py-1.5 px-2.5 text-xs rounded-lg border border-line bg-surface cursor-pointer font-medium" onchange="this.form.submit()">
                            <option value="">সব ধরন · All Categories</option>
                            @foreach($categories as $catKey => $catLabel)
                                <option value="{{ $catKey }}" @selected(request('category') === $catKey)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                        @if(request('category'))
                            <a href="{{ route('expenses.index', ['month' => $selectedMonth]) }}" class="text-muted hover:text-ink font-medium text-xs px-1">Reset</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-raised/80 text-ink">
                            <th class="w-14 border border-line px-3 py-2.5 text-center font-semibold">ক্র:নং</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">তারিখ · Date</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">খরচের নাম · Purpose</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">ধরন · Category</th>
                            <th class="border border-line px-3 py-2.5 text-left font-semibold">হিসাবের নিয়ম · How Added</th>
                            <th class="border border-line px-3 py-2.5 text-right font-semibold">টাকা · Amount</th>
                            <th class="border border-line px-3 py-2.5 text-center font-semibold">কাজ · Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $index => $expense)
                            <tr class="hover:bg-[#edf3dc]/60 even:bg-canvas/40">
                                <td class="border border-line px-3 py-2.5 text-center font-mono text-muted">{{ $expenses->firstItem() + $index }}</td>
                                <td class="border border-line px-3 py-2.5 tabular-nums whitespace-nowrap font-semibold text-ink">{{ $expense->expense_date->format('d/m/y') }}</td>
                                <td class="border border-line px-3 py-2.5">
                                    <strong class="text-ink">{{ $expense->title }}</strong>
                                    @if($expense->notes)
                                        <span class="hint block text-xs truncate max-w-xs">{{ $expense->notes }}</span>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5">
                                    <span class="pill text-xs font-semibold">
                                        {{ $categories[$expense->category] ?? ucfirst($expense->category) }}
                                    </span>
                                </td>
                                <td class="border border-line px-3 py-2.5">
                                    @if($expense->allocation_method === 'pro_rata_finished_dozens')
                                        <span class="inline-flex items-center gap-1.5 text-xs text-accent font-semibold">
                                            <span class="h-2 w-2 rounded-full bg-accent"></span>
                                            সব লটে ভাগ · Shared
                                        </span>
                                    @elseif($expense->allocation_method === 'lot_specific' && $expense->lot)
                                        <a href="{{ route('lots.show', $expense->lot) }}" class="link text-xs font-bold">
                                            শুধু লট {{ $expense->lot->lot_number }} · Lot only
                                        </a>
                                    @else
                                        <span class="text-muted text-xs">আলাদা খরচ · Not in lots</span>
                                    @endif
                                </td>
                                <td class="border border-line px-3 py-2.5 text-right font-bold text-ink tabular-nums whitespace-nowrap">
                                    {{ $currency }} {{ number_format((float) $expense->amount, 2) }}
                                </td>
                                <td class="border border-line px-3 py-2.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a class="btn btn-secondary btn-xs" href="{{ route('expenses.edit', $expense) }}">এডিট</a>
                                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('এই খরচটি মুছে ফেলবেন? · Delete this expense?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-secondary btn-xs text-rose-700">ডিলিট</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="border border-line px-4 py-8 text-center text-muted">
                                    এই মাসে কোনো খরচ লেখা হয়নি · No expenses recorded for {{ date('F Y', strtotime($selectedMonth.'-01')) }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($expenses->count())
                        <tfoot>
                            <tr class="bg-raised/90 font-bold text-ink">
                                <td colspan="5" class="border border-line px-3 py-3 text-right">এই মাসের মোট · Month Total</td>
                                <td class="border border-line px-3 py-3 text-right tabular-nums">{{ $currency }} {{ number_format((float) $totalAmount, 2) }}</td>
                                <td class="border border-line px-3 py-3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if($expenses->hasPages())
                <div class="px-4 py-3 border-t border-line">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
