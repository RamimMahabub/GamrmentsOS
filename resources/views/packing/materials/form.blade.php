<x-app-layout>
    <x-slot name="header">
        <x-page-heading :title="$material->exists ? 'প্যাকিং সামগ্রী এডিট · Edit Material' : 'নতুন প্যাকিং সামগ্রী · Add Packaging Material'" subtitle="প্যাকিংয়ে ব্যবহৃত পলি, স্টিকার ও প্যাকেট সামগ্রী যোগ করুন · Define packaging material.">
            <a class="btn btn-secondary" href="{{ route('packing-materials.index') }}">পিছনে · Back</a>
        </x-page-heading>
    </x-slot>

    <form method="POST" action="{{ $material->exists ? route('packing-materials.update', $material) : route('packing-materials.store') }}" class="max-w-3xl">
        @csrf
        @if($material->exists)
            @method('PUT')
        @endif

        <input type="hidden" name="unit" value="{{ old('unit', $material->unit ?? 'pcs') }}">
        <input type="hidden" name="is_active" value="1">

        <div class="panel overflow-hidden border border-line bg-surface">
            <div class="panel-head">
                <div>
                    <h2>সামগ্রীর বিবরণ · Material Details</h2>
                    <span class="hint">নোট ছাড়া বাকি সব তথ্য দেওয়া বাধ্যতামূলক · All fields except Notes are required.</span>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="field">
                        <span>সামগ্রীর নাম · Material name <b class="text-rose-600">*</b></span>
                        <input type="text" required name="name" value="{{ old('name', $material->name) }}" placeholder="যেমন: পলি ব্যাগ ১০x১২ বা সাইজ স্টিকার M">
                    </label>

                    @php
                        $selectedCategory = old('category', $material->category);
                        if ($selectedCategory === 'size_sticker') {
                            $selectedCategory = 'other_sticker';
                        }
                    @endphp
                    <label class="field">
                        <span>ধরন · Category <b class="text-rose-600">*</b></span>
                        <select required name="category">
                            <option value="">বাছাই করুন · Choose category</option>
                            <option value="other_sticker" @selected($selectedCategory === 'other_sticker')>স্টিকার · Stickers</option>
                            <option value="poly_bag" @selected($selectedCategory === 'poly_bag')>পলি · Poly</option>
                            <option value="packet_material" @selected($selectedCategory === 'packet_material')>প্যাকেট · Packet</option>
                            <option value="other" @selected($selectedCategory === 'other')>অন্যান্য · Other</option>
                        </select>
                    </label>
                </div>

                <label class="field">
                    <span>নোট · Notes <span class="font-normal text-muted">(ঐচ্ছিক · Optional)</span></span>
                    <input type="text" name="notes" value="{{ old('notes', $material->notes) }}" placeholder="যেমন: সাইজ (S, M, L, XL), ব্র্যান্ড ইত্যাদি · e.g. Sizes, brands etc.">
                </label>

                <div class="field">
                    <span>প্রয়োজনীয় পরিমাণ · Product needed <b class="text-rose-600">*</b></span>
                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-line bg-raised/40 px-4 py-3">
                        <span class="text-sm font-medium text-ink">প্রতি প্যাকিংয়ে দরকার · Needed</span>
                        <input type="number" required step="any" min="0.0001" name="material_qty" value="{{ old('material_qty', $material->material_qty ? (float) $material->material_qty : 1) }}" class="w-24 text-center font-semibold bg-surface" aria-label="Material quantity">
                        <span class="text-sm font-medium text-ink">সামগ্রী, প্রতি · material per</span>
                        <input type="number" required step="1" min="1" name="per_pieces" value="{{ old('per_pieces', $material->per_pieces ?? 1) }}" class="w-24 text-center font-semibold bg-surface" aria-label="Per pieces">
                        <span class="text-sm font-medium text-ink">পিস · piece</span>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <label class="field">
                        <span>মজুদ পরিমাণ · Quantity <b class="text-rose-600">*</b></span>
                        <input type="number" required step="1" min="0" name="stock_quantity" value="{{ old('stock_quantity', $material->exists ? (int) ((float) ($currentStock ?? 0)) : 0) }}" placeholder="0">
                    </label>

                    <label class="field">
                        <span>একক মূল্য · Cost per unit ({{ $currency }}) <b class="text-rose-600">*</b></span>
                        <input type="number" required step="0.01" min="0" name="cost_per_unit" value="{{ old('cost_per_unit', $material->cost_per_unit !== null ? (float) $material->cost_per_unit : '') }}" placeholder="0.00">
                    </label>

                    <label class="field">
                        <span>কম মজুদ সতর্কতা · Low stock alert <b class="text-rose-600">*</b></span>
                        <input type="number" required step="1" min="0" name="min_stock_alert" value="{{ old('min_stock_alert', $material->min_stock_alert ?? 200) }}">
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-line bg-canvas/40 px-6 py-4">
                <a href="{{ route('packing-materials.index') }}" class="btn btn-secondary">বাতিল · Cancel</a>
                <button type="submit" class="btn btn-primary font-bold">
                    {{ $material->exists ? 'আপডেট করুন · Update Material' : 'সেভ করুন · Save Material' }}
                </button>
            </div>
        </div>
    </form>
</x-app-layout>
