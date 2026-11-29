<x-app-layout>
    <x-slot name="header">
        <x-page-heading :title="$expense->exists ? 'খরচ এডিট · Edit Expense' : 'নতুন খরচ লিখুন · Add Expense'" subtitle="কারখানা ভাড়া, বিদ্যুৎ বিল, বেতন বা নির্দিষ্ট লটের খরচ সহজে লিখুন · Record factory or lot expenses.">
            <a class="btn btn-secondary" href="{{ route('expenses.index') }}">পিছনে · Back</a>
        </x-page-heading>
    </x-slot>

    <form method="POST"
          action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
          class="max-w-3xl space-y-4"
          x-data="{ method: '{{ old('allocation_method', $expense->allocation_method ?? 'pro_rata_finished_dozens') }}' }">
        @csrf
        @if($expense->exists)
            @method('PUT')
        @endif

        {{-- Friendly Bangla Step-by-Step Guide --}}
        <div class="rounded-xl border border-line bg-surface p-4 text-xs text-ink space-y-1 shadow-2xs">
            <div class="font-bold text-sm">কীভাবে খরচ লিখবেন? · Easy Guide</div>
            <p class="text-muted leading-relaxed">
                ১. খরচের নাম, ধরন, টাকা ও তারিখ লিখুন।
                ২. নিচে <strong>“খরচ কীভাবে যোগ হবে”</strong> বাছাই করুন — ভাড়া, বিদ্যুৎ ও বেতন সাধারণত <strong>“সব লটে সমান হারে ভাগ হবে”</strong> থাকে। কোনো একটি বিশেষ লটের খরচ হলে <strong>“শুধু একটি নির্দিষ্ট লটে যোগ হবে”</strong> বাছাই করুন।
            </p>
        </div>

        <div class="panel overflow-hidden border border-line bg-surface">
            <div class="panel-head">
                <div>
                    <h2>খরচের বিবরণ · Expense Details</h2>
                    <span class="hint">নোট ছাড়া বাকি সব ঘর পূরণ করুন · Fill all required fields.</span>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <label class="field">
                    <span>খরচের নাম / কারণ · Expense Title <b class="text-rose-600">*</b></span>
                    <input type="text" required name="title" value="{{ old('title', $expense->title) }}" placeholder="যেমন: নভেম্বর মাসের কারখানা ভাড়া / বিদ্যুৎ বিল · e.g. Factory Rent">
                </label>

                <div class="grid gap-5 sm:grid-cols-3">
                    <label class="field">
                        <span>খরচের ধরন · Category <b class="text-rose-600">*</b></span>
                        <select required name="category">
                            <option value="">বাছাই করুন · Choose</option>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $expense->category) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="field">
                        <span>টাকার পরিমাণ · Amount ({{ $currency }}) <b class="text-rose-600">*</b></span>
                        <input type="number" step="0.01" min="0.01" required name="amount" value="{{ old('amount', $expense->amount) }}" placeholder="0.00">
                    </label>

                    <label class="field">
                        <span>তারিখ · Expense Date <b class="text-rose-600">*</b></span>
                        <input type="date" required name="expense_date" value="{{ old('expense_date', $expense->expense_date?->toDateString() ?? now()->toDateString()) }}">
                    </label>
                </div>

                <div class="space-y-3 pt-1">
                    <label class="field">
                        <span>খরচ কীভাবে যোগ হবে? · How to Count This Expense <b class="text-rose-600">*</b></span>
                        <select required name="allocation_method" x-model="method">
                            <option value="pro_rata_finished_dozens">সব লটে সমান হারে ভাগ হবে · Share across all active lots</option>
                            <option value="lot_specific">শুধু একটি নির্দিষ্ট লটে যোগ হবে · Add to one specific lot only</option>
                            <option value="unallocated">আলাদা হিসাব (কোনো লটে যোগ হবে না) · Keep separate (Not added to lots)</option>
                        </select>
                    </label>

                    {{-- Live Plain-Bangla Explanation Box --}}
                    <div x-show="method === 'pro_rata_finished_dozens'" class="rounded-lg border border-accent-line bg-accent-soft/40 p-3 text-xs text-ink">
                        <strong>সব লটে ভাগ (ভাড়া, কারেন্ট বিল, স্টাফ বেতন):</strong> এই মাসে কাটিং থেকে প্যাকিং পর্যন্ত যত পিস কাজ হয়েছে (স্যান্ডো + আন্ডারপ্যান্টস), মোট পিস দিয়ে ভাগ করে প্রতিটি লটের পিস অনুযায়ী যোগ হবে। (নিটিং বা ডাইংয়ে থাকা লটে যোগ হবে না।)
                    </div>

                    <div x-show="method === 'lot_specific'" x-cloak class="rounded-lg border border-blue-200 bg-blue-50/50 p-3 text-xs text-ink space-y-3">
                        <div>
                            <strong>শুধু একটি লটের খরচ:</strong> এই পুরো টাকাটা নিচে বাছাই করা লটের খরচে সরাসরি যোগ হবে।
                        </div>
                        <label class="field">
                            <span>কোন লটের খরচ? · Select Lot <b class="text-rose-600">*</b></span>
                            <select name="lot_id" :required="method === 'lot_specific'" class="w-full bg-surface">
                                <option value="">লট বাছাই করুন · Choose lot</option>
                                @foreach($lots as $lot)
                                    <option value="{{ $lot->id }}" @selected(old('lot_id', $expense->lot_id) == $lot->id)>লট · Lot {{ $lot->lot_number }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div x-show="method === 'unallocated'" x-cloak class="rounded-lg border border-line bg-raised/50 p-3 text-xs text-muted">
                        <strong>আলাদা হিসাব:</strong> এই খরচটি শুধু খরচের খাতায় জমা থাকবে, কোনো লটের উৎপাদন খরচে যোগ হবে না।
                    </div>
                </div>

                <label class="field">
                    <span>নোট / রশিদ নম্বর · Notes <span class="font-normal text-muted">(ঐচ্ছিক · Optional)</span></span>
                    <textarea name="notes" rows="2" placeholder="যেমন: ভাউচার নম্বর, রশিদ বা চেক নম্বর · Optional receipt or note...">{{ old('notes', $expense->notes) }}</textarea>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-line bg-canvas/40 px-6 py-4">
                <a href="{{ route('expenses.index') }}" class="btn btn-secondary">বাতিল · Cancel</a>
                <button type="submit" class="btn btn-primary font-bold">
                    {{ $expense->exists ? 'আপডেট করুন · Update Expense' : 'সেভ করুন · Save Expense' }}
                </button>
            </div>
        </div>
    </form>
</x-app-layout>
