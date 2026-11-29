<x-app-layout>
    <div class="space-y-4">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink">লট সামগ্রী · Lot Packing Materials</h1>
                <p class="text-xs text-muted">প্রতিটি লটের জন্য পলি, স্টিকার ও প্যাকেট বাছাই করুন · Assign packing materials for each lot.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a class="btn btn-secondary" href="{{ route('packing-jobs.create') }}">&larr; প্যাকিং ফর্ম · Back to Packing</a>
                <a class="btn btn-primary" href="{{ route('packing-materials.create') }}">
                    <x-icon name="plus" class="h-4 w-4"/>
                    নতুন সামগ্রী · Add Material
                </a>
            </div>
        </div>

        {{-- Matching Packing Stage Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="stage-tabs">
                <a href="{{ route('packing-jobs.index') }}" class="stage-tab">
                    <span class="stage-tab-num">১</span>
                    <span>প্যাকিং খাতা</span>
                    <span class="stage-tab-sub">Packing jobs</span>
                </a>
                <a href="{{ route('packing-materials.index') }}" class="stage-tab">
                    <span class="stage-tab-num">২</span>
                    <span>প্যাকিং সামগ্রী</span>
                    <span class="stage-tab-sub">Materials</span>
                </a>
                <span class="stage-tab is-active">
                    <span class="stage-tab-num">৩</span>
                    <span>লট সামগ্রী</span>
                    <span class="stage-tab-sub">Lot Materials</span>
                </span>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-xs font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-5 items-start">
            {{-- Lots Sidebar --}}
            <div class="panel overflow-hidden border border-line bg-surface">
                <div class="panel-head">
                    <div>
                        <h2>লট বাছাই করুন · Select a Lot</h2>
                        <span class="hint">একটি লটে ক্লিক করুন</span>
                    </div>
                </div>
                <div class="p-3 space-y-1.5">
                    @forelse($lots as $lotItem)
                        @php
                            $isSelected = $activeLot && $activeLot->id === $lotItem->id;
                            $assignedCount = $lotItem->packingMaterials->count();
                        @endphp
                        <a href="{{ route('lots.packing-materials.index', ['lot_id' => $lotItem->id]) }}"
                           class="flex items-center justify-between p-2.5 rounded-lg border text-xs transition {{ $isSelected ? 'bg-[#1f2025] text-white font-bold border-[#2e3038] shadow-xs' : 'border-line/70 bg-surface hover:bg-[#edf3dc]/60 text-ink' }}">
                            <span class="font-mono">{{ $lotItem->lot_number }}</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-semibold {{ $isSelected ? 'bg-[#d5ff27]/20 text-[#d5ff27]' : ($assignedCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-raised text-muted') }}">
                                {{ $assignedCount }} টি সেট
                            </span>
                        </a>
                    @empty
                        <p class="text-xs text-muted p-2">কোনো লট পাওয়া যায়নি · No lots found.</p>
                    @endforelse
                </div>
            </div>

            {{-- Materials Configuration Panel for Selected Lot --}}
            <div class="lg:col-span-3">
                @if($activeLot)
                    <form method="POST" action="{{ route('lots.packing-materials.update', $activeLot) }}" class="panel overflow-hidden border border-line bg-surface">
                        @csrf
                        @method('PUT')

                        <div class="panel-head flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-muted">লট সামগ্রী সেটিং · Configuring Lot</div>
                                <h2 class="text-lg font-mono font-black text-ink">{{ $activeLot->lot_number }}</h2>
                                <span class="hint">এই লটের প্যাকিংয়ের জন্য ব্যবহৃত সামগ্রীগুলোতে টিক দিন এবং সেভ করুন। · Check the materials used for this lot and save.</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('lots.show', $activeLot) }}" class="btn btn-secondary btn-xs">লট দেখুন · View Lot &nearr;</a>
                                <button type="submit" class="btn btn-primary">সেভ করুন · Save Lot Materials</button>
                            </div>
                        </div>

                        <div class="p-6 space-y-6">
                            @php
                                $assignedIds = $activeLot->packingMaterials->pluck('id')->all();
                                $byCategory = $materials->groupBy(fn ($m) => $m->category === 'size_sticker' ? 'other_sticker' : $m->category);
                                $catGroups = [
                                    'other_sticker' => '১. স্টিকার · Stickers',
                                    'poly_bag' => '২. পলি · Poly',
                                    'packet_material' => '৩. প্যাকেট · Packet',
                                    'other' => '৪. অন্যান্য · Other',
                                ];
                            @endphp

                            @foreach($catGroups as $catKey => $catTitle)
                                <div class="space-y-3">
                                    <h3 class="font-bold text-xs text-ink border-l-2 border-accent pl-2.5">
                                        {{ $catTitle }}
                                    </h3>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5">
                                        @forelse($byCategory->get($catKey, collect()) as $m)
                                            <label class="flex items-start gap-2.5 p-3 rounded-lg border border-line bg-raised/20 hover:bg-[#edf3dc]/50 cursor-pointer text-xs">
                                                <input type="checkbox" name="material_ids[]" value="{{ $m->id }}" @checked(in_array($m->id, $assignedIds)) class="mt-0.5">
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-bold text-ink truncate">{{ $m->name }}</div>
                                                    @if($m->notes || $m->size_code)
                                                        <div class="text-[11px] text-muted truncate mt-0.5">{{ $m->notes ?: 'Size: '.$m->size_code }}</div>
                                                    @endif
                                                    <div class="text-[10px] text-muted mt-1 flex items-center justify-between">
                                                        <span>{{ (float) ($m->material_qty ?? 1) }} / {{ $m->per_pieces ?? 1 }} pc</span>
                                                        <span class="font-semibold {{ $m->available_stock > 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                                            {{ number_format((float) $m->available_stock) }} {{ $m->unit }} মজুদ
                                                        </span>
                                                    </div>
                                                </div>
                                            </label>
                                        @empty
                                            <div class="col-span-full p-3 rounded-lg border border-dashed border-line text-xs text-muted flex items-center justify-between">
                                                <span>এই ক্যাটাগরিতে কোনো সামগ্রী নেই · No items in this category.</span>
                                                <a class="link font-semibold" href="{{ route('packing-materials.create') }}">+ নতুন যোগ করুন · Add</a>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-canvas/40 px-6 py-4">
                            <span class="text-xs text-muted">সেভ করলে {{ $activeLot->lot_number }} প্যাকিং করার সময় এই সামগ্রীগুলো স্বয়ংক্রিয়ভাবে হিসাব হবে।</span>
                            <button type="submit" class="btn btn-primary">সেভ করুন · Save Lot Materials</button>
                        </div>
                    </form>
                @else
                    <div class="panel border border-line bg-surface p-10 text-center space-y-3">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-raised text-ink">
                            <x-icon name="layers" class="h-6 w-6"/>
                        </div>
                        <h2 class="text-base font-bold text-ink">বাম দিক থেকে একটি লট বাছাই করুন · Select a Lot from the Left</h2>
                        <p class="text-xs text-muted max-w-md mx-auto leading-relaxed">
                            প্যাকিং শুরু করার আগে প্রতিটি লটের জন্য কোন পলি, স্টিকার এবং প্যাকেট ব্যবহার হবে তা বাছাই করে সেভ করুন।
                            <span class="block mt-1">Choose a lot from the list on the left to assign its poly, stickers, packet, and other materials before packing.</span>
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
