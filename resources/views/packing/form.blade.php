<x-app-layout>
    <x-slot name="header">
        <x-page-heading :title="$job->exists ? 'প্যাকিং এডিট · Edit Packing' : 'নতুন প্যাকিং · Add Packing'" subtitle="আয়রন ও কিউসি থেকে পাওয়া পিস বাছাই করে ৬-পিস প্যাকেট হিসাব লিখুন · Pack finished pieces into 6-pc packets.">
            <a class="btn btn-secondary" href="{{ route('packing-jobs.index') }}">পিছনে · Back</a>
        </x-page-heading>
    </x-slot>

    <form method="POST" action="{{ $job->exists ? route('packing-jobs.update', $job) : route('packing-jobs.store') }}" x-data="packingForm(@js(['available' => $available, 'rows' => $rows, 'materials' => $materials, 'lots' => $lots ?? []]))" class="space-y-6">
        @csrf
        @if($job->exists)
            @method('PUT')
        @endif

        @if($errors->has('materials'))
            <div class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-xs text-rose-800">
                <div class="font-bold text-sm mb-1 flex items-center gap-1.5">
                    <x-icon name="alert" class="h-4 w-4 text-rose-600"/>
                    Packaging Materials Shortage — Please Restock Before Packing
                </div>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->get('materials') as $msg)
                        @if(is_array($msg))
                            @foreach($msg as $subMsg)
                                <li>{{ $subMsg }}</li>
                            @endforeach
                        @else
                            <li>{{ $msg }}</li>
                        @endif
                    @endforeach
                </ul>
                <div class="mt-3">
                    <a href="{{ route('packing-materials.index') }}" class="btn btn-secondary btn-xs font-semibold">
                        Go to Packaging Materials Inventory &rarr;
                    </a>
                </div>
            </div>
        @endif

        <!-- Meta Header: Date, Staff, Rate, Notes & Additional Costs -->
        @php
            $packingCurrency = \App\Models\Setting::getValue('currency_label', '৳');
        @endphp
        <section class="panel p-6 space-y-4">
            <div class="grid gap-5 sm:grid-cols-4">
                <label class="field">
                    <span>তারিখ · Date</span>
                    <input type="date" required name="packing_date" value="{{ old('packing_date', $job->packing_date?->toDateString() ?? now()->toDateString()) }}">
                </label>
                <label class="field">
                    <span>অপারেটর · Operator / Staff</span>
                    <select required name="staff_id">
                        <option value="">স্টাফ বাছাই করুন · Choose staff</option>
                        @foreach($staffs as $staff)
                            <option value="{{ $staff->id }}" @selected(old('staff_id', $job->staff_id) == $staff->id)>{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>প্যাকিং রেট / ডজন ({{ $packingCurrency }}) · Packing Rate / Doz</span>
                    <input type="number" step="0.01" min="0" name="rate_per_dozen" value="{{ old('rate_per_dozen', $job->rate_per_dozen !== null ? number_format((float) $job->rate_per_dozen, 2, '.', '') : '') }}" placeholder="0.00 (ঐচ্ছিক · Optional)">
                </label>
                <label class="field">
                    <span>নোট · Notes</span>
                    <textarea name="notes" placeholder="ঐচ্ছিক নোট লিখুন · Optional notes...">{{ old('notes', $job->notes) }}</textarea>
                </label>
            </div>
            <x-additional-costs-input
                :items="$job->additional_costs ?? []"
                :presets="['Carrying Cost', 'Labour Cost', 'Carton / Tape']"
                title="প্যাকিং অতিরিক্ত খরচ · Packing Additional Costs (Optional)"
                subtitle="প্যাকিংয়ের গাড়ি ভাড়া, লেবার বা অন্যান্য খরচ যোগ করুন · Add carrying, labour, or other packing costs."
                :currency="$packingCurrency"
            />
        </section>

        <!-- Lot Packaging Material Configuration (Collapsible to keep screen clean) -->
        <details class="panel bg-[#fafafa] border border-line rounded-xl overflow-hidden" x-show="lotsMeta.length > 0">
            <summary class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 cursor-pointer select-none hover:bg-raised/40">
                <div>
                    <h3 class="text-xs font-bold text-ink flex items-center gap-1.5">
                        <x-icon name="package" class="h-3.5 w-3.5 text-accent"/>
                        লটের প্যাকিং সামগ্রী · Lot Packaging Materials <span class="font-normal text-muted">(দেখতে ক্লিক করুন · Optional)</span>
                    </h3>
                </div>
                <a href="{{ route('lots.packing-materials.index') }}" class="btn btn-secondary btn-xs font-semibold" @click.stop>
                    <x-icon name="layers" class="h-3 w-3 mr-1 inline text-muted"/>সামগ্রী সেটিংস · Manage &rarr;
                </a>
            </summary>

            <div class="space-y-3 p-5 pt-2 border-t border-line/60">
                <template x-for="l in lotsMeta" :key="l.id">
                    <div class="p-3 bg-surface border border-line rounded-lg">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono font-bold text-xs text-ink flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-accent"></span>
                                লট · Lot: <span x-text="l.lot_number"></span>
                            </span>
                            <span class="text-[10px] text-muted font-medium" x-text="(l.selected_material_ids?.length || 0) + ' টি সামগ্রী বাছাইকৃত'"></span>
                        </div>
                        <template x-if="materials.length === 0">
                            <div class="p-3 rounded border border-dashed border-line text-xs text-muted flex items-center justify-between">
                                <span>কোনো প্যাকিং সামগ্রী যোগ করা হয়নি।</span>
                                <a href="{{ route('packing-materials.create') }}" class="btn btn-secondary btn-xs font-semibold">+ সামগ্রী যোগ করুন · Add</a>
                            </div>
                        </template>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2" x-show="materials.length > 0">
                            <template x-for="m in materials" :key="m.id">
                                <label class="flex items-center gap-2 p-1.5 rounded border border-line/80 bg-raised/30 hover:bg-surface cursor-pointer text-xs">
                                    <input type="checkbox" :name="`lot_materials[${l.id}][]`" :value="m.id" :checked="l.selected_material_ids?.includes(m.id)" @change="toggleLotMaterial(l, m.id, $event.target.checked)">
                                    <div class="truncate">
                                        <div class="font-semibold text-ink truncate text-[11px]" x-text="m.name"></div>
                                        <div class="text-[10px] text-muted">
                                            <span x-text="m.category.replace('_', ' ')"></span>
                                            <span x-show="m.size_code" x-text="' (' + m.size_code + ')'"></span>
                                            · <span :class="Number(m.balance || 0) <= 0 ? 'text-rose-600 font-bold' : 'text-emerald-700'" x-text="m.balance + ' মজুদ'"></span>
                                        </div>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </details>

        <!-- Packing Stage Panel -->
        <section class="panel sewing-stage-panel">
            <div class="sewing-stage-header">
                <div class="sewing-stage-icon">
                    <x-icon name="package" class="h-6 w-6"/>
                </div>
                <div>
                    <div class="sewing-eyebrow">প্যাকিং স্টেশন · Packing station</div>
                    <h2>প্যাকিংয়ের জন্য প্রস্তুত ব্যাচ · Batches ready for packing</h2>
                    <p class="hint">ব্যাচ বাছাই করে ডজন ও পিস লিখুন।</p>
                </div>
            </div>

            <!-- Native GarmentsOS Live Overview KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 p-4 bg-[#f8f8fa] border-b border-line">
                <div class="sewing-overview-kpi sewing-overview-kpi-primary">
                    <span>মোট প্যাকিং · Total to Pack</span>
                    <strong x-text="totalPackedPieces.toLocaleString() + ' pcs'">0 pcs</strong>
                    <small x-text="totalPackets + ' প্যাকেট (৬/প্যাকেট) · ' + totalDozens + ' ডজন'">0 pkts</small>
                </div>
                <div class="sewing-overview-kpi">
                    <span>পলি ব্যাগ · Poly Bags (1/pc)</span>
                    <strong x-text="totalPackedPieces.toLocaleString() + ' pcs'">0 pcs</strong>
                    <small :class="Number(getMaterialStock('poly_bag')?.balance || 0) < totalPackedPieces ? 'text-rose-600 font-semibold' : 'text-emerald-700'" x-text="Number(getMaterialStock('poly_bag')?.balance || 0).toLocaleString() + ' মজুদ · in stock'"></small>
                </div>
                <div class="sewing-overview-kpi">
                    <span>প্যাকেট ব্যাগ · Packet Bags (1/6pc)</span>
                    <strong class="text-accent" x-text="totalPacketMaterials.toLocaleString() + ' pkts'">0 pkts</strong>
                    <small :class="Number(getMaterialStock('packet_material')?.balance || 0) < totalPacketMaterials ? 'text-rose-600 font-semibold' : 'text-emerald-700'" x-text="Number(getMaterialStock('packet_material')?.balance || 0).toLocaleString() + ' মজুদ · in stock'"></small>
                </div>
                <div class="sewing-overview-kpi">
                    <span>সাইজ স্টিকার · Size Stickers (1/pc)</span>
                    <strong x-text="totalPackedPieces.toLocaleString() + ' pcs'">0 pcs</strong>
                    <small class="truncate" x-text="Object.keys(sizeBreakdown).map(s => s + ': ' + sizeBreakdown[s]).join(', ') || 'ডায়া অনুযায়ী অটো সাইজ'"></small>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3 bg-[#fafafc]">
                <div class="flex flex-wrap items-center gap-2.5">
                    <input type="search" class="text-xs py-1.5 px-3 rounded-xl border border-line bg-surface focus:border-accent w-44 sm:w-52" placeholder="খুঁজুন (লট, রঙ, ডায়া)..." x-model="search">
                    <select class="text-xs font-semibold py-1.5 pl-3 pr-8 rounded-xl border border-line bg-surface text-ink focus:border-accent cursor-pointer min-w-[7.5rem]" x-model="lotFilter">
                        <option value="">সব লট · All lots</option>
                        <template x-for="l in lots" :key="l">
                            <option :value="l" x-text="l"></option>
                        </template>
                    </select>
                    <select class="text-xs font-semibold py-1.5 pl-3 pr-8 rounded-xl border border-line bg-surface text-ink focus:border-accent cursor-pointer min-w-[6.5rem]" x-model="diaFilter">
                        <option value="">সব ডায়া · All DIA</option>
                        <template x-for="d in dias" :key="d">
                            <option :value="d" x-text="'DIA ' + d"></option>
                        </template>
                    </select>
                    <select class="text-xs font-semibold py-1.5 pl-3 pr-8 rounded-xl border border-line bg-surface text-ink focus:border-accent cursor-pointer min-w-[7.5rem]" x-model="colorFilter">
                        <option value="">সব রঙ · All colors</option>
                        <template x-for="c in colors" :key="c">
                            <option :value="c" x-text="c"></option>
                        </template>
                    </select>
                    <button type="button" x-show="search || lotFilter || diaFilter || colorFilter" @click="search = ''; lotFilter = ''; diaFilter = ''; colorFilter = '';" class="text-xs text-muted hover:text-accent font-medium px-1">মুছুন · Clear</button>
                </div>
                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer text-ink">
                        <input type="checkbox" class="sewing-row-checkbox" :checked="allSelected(filteredAvailable)" x-effect="$el.indeterminate = partiallySelected(filteredAvailable)" :disabled="!filteredAvailable.length" @change="toggleAll(filteredAvailable, $event.target.checked)">
                        সব বাছাই করুন · Select all
                    </label>
                    <div class="text-xs text-muted font-medium">
                        <span x-text="filteredAvailable.length"></span> / <span x-text="available.length"></span> ব্যাচ
                        <span x-show="rows.length" class="ml-1 text-accent font-semibold" x-text="'(' + rows.length + ' বাছাইকৃত)'"></span>
                    </div>
                </div>
            </div>

            <!-- Color Queue -->
            <div class="sewing-color-queue">
                <template x-for="group in colorGroups" :key="group.color">
                    <section class="sewing-color-queue-section">
                        <div class="sewing-color-section-heading flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <label class="flex items-center gap-2 cursor-pointer" :title="'Select all ' + group.color + ' batches'">
                                    <input type="checkbox" class="sewing-row-checkbox" :checked="allSelected(group.rows)" x-effect="$el.indeterminate = partiallySelected(group.rows)" @change="toggleAll(group.rows, $event.target.checked)">
                                    <span class="sewing-color"><span class="sewing-color-dot" :style="{ background: group.color.toLowerCase() }"></span><strong x-text="group.color"></strong></span>
                                </label>
                            </div>
                            <span class="sewing-color-count" x-text="group.rows.length + ' batches'"></span>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table packing-stage-table">
                                <thead>
                                    <tr>
                                        <th class="sewing-select-column" style="width: 3.5rem; text-align: center;">
                                            <label class="flex items-center justify-center cursor-pointer" :title="'Select all ' + group.color">
                                                <input type="checkbox" class="sewing-row-checkbox" style="width: 1.15rem !important; height: 1.15rem !important; min-width: 1.15rem !important; max-width: 1.15rem !important; display: block; margin: 0 auto;" :checked="allSelected(group.rows)" x-effect="$el.indeterminate = partiallySelected(group.rows)" @change="toggleAll(group.rows, $event.target.checked)">
                                            </label>
                                        </th>
                                        <th>ব্যাচ · Batch</th>
                                        <th>ডায়া · DIA</th>
                                        <th style="text-align: center;">সাইজ · Size</th>
                                        <th class="number">আছে · Available<br><small>আয়রন/কিউসি থেকে</small></th>
                                        <th class="number" style="text-align: center;">প্যাকিং পরিমাণ · Quantity<br><small>ডজন + পিস</small></th>
                                        <th class="number">মোট পিস · Pieces</th>
                                        <th class="number">প্যাকেট · Packets<br><small>৬ পিস/প্যাকেট</small></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(batch, sIdx) in group.rows" :key="batch.group_key">
                                        <tr :class="(selected(batch) ? 'sewing-source-selected' : '') + (sIdx % 2 === 1 ? ' row-even bg-[#f7f9fc]' : ' bg-white')">
                                            <td class="sewing-select-column" style="width: 3.5rem; text-align: center;">
                                                <input type="checkbox" class="sewing-row-checkbox" style="width: 1.15rem !important; height: 1.15rem !important; min-width: 1.15rem !important; max-width: 1.15rem !important; display: block; margin: 0 auto;" :checked="selected(batch)" @change="toggle(batch)" :aria-label="'Select ' + batch.lot + ' ' + batch.color + ' DIA ' + batch.dia">
                                                <template x-if="selected(batch)">
                                                    <input type="hidden" :name="`rows[${rowIndex(batch)}][group_key]`" :value="batch.group_key">
                                                </template>
                                            </td>
                                            <td>
                                                <strong x-text="batch.lot"></strong>
                                    <span class="hint block text-[11px]" x-show="batch.batch_number" x-text="'Batch ' + batch.batch_number"></span>
                                                <span class="hint block text-[11px]" x-text="batch.source_step"></span>
                                            </td>
                                            <td>
                                                <span class="pill" x-text="'DIA ' + batch.dia"></span>
                                            </td>
                                            <td style="text-align: center;">
                                                <template x-if="selected(batch)">
                                                    <input type="text" :name="`rows[${rowIndex(batch)}][size]`" x-model="selectedRow(batch).size" class="w-16 py-1 px-2 text-xs font-bold uppercase rounded border border-line bg-surface text-center focus:border-accent" placeholder="Size" style="max-width: 4.5rem !important; min-width: 0 !important; width: 4.5rem !important;">
                                                </template>
                                                <template x-if="!selected(batch)">
                                                    <span class="pill font-semibold uppercase text-xs" x-text="batch.suggested_size"></span>
                                                </template>
                                            </td>
                                            <td class="number">
                                                <div class="sewing-available-quantity">
                                                    <strong x-text="batch.total_pieces + ' pcs'"></strong>
                                                    <span x-text="batch.dozens + ' doz ' + (batch.pieces ? '+ ' + batch.pieces + ' pcs' : '')"></span>
                                                </div>
                                            </td>
                                            <td class="number">
                                                <template x-if="selected(batch)">
                                                    <div class="sewing-compact-quantity">
                                                        <label><span>ডজন · Doz</span><input class="sewing-stage-quantity-input" type="number" required min="0" step="1" :name="`rows[${rowIndex(batch)}][dozens]`" x-model.number="selectedRow(batch).dozens" placeholder="0" aria-label="Packed dozen"></label>
                                                        <b>+</b>
                                                        <label><span>পিস · Pcs</span><input class="sewing-stage-quantity-input" type="number" required min="0" max="11" step="1" :name="`rows[${rowIndex(batch)}][pieces]`" x-model.number="selectedRow(batch).pieces" placeholder="0" aria-label="Packed pieces"></label>
                                                    </div>
                                                </template>
                                                <span x-show="!selected(batch)" class="hint">বাছাই করুন · Select</span>
                                            </td>
                                            <td class="number font-bold">
                                                <template x-if="selected(batch)">
                                                    <span :class="rowPieces(batch) > batch.total_pieces ? 'text-danger font-bold' : 'text-ink'" x-text="rowPieces(batch) + ' pcs'"></span>
                                                </template>
                                                <span x-show="!selected(batch)" class="hint">—</span>
                                            </td>
                                            <td class="number font-semibold text-accent">
                                                <template x-if="selected(batch)">
                                                    <span x-text="rowPackets(batch) + ' pkts'"></span>
                                                </template>
                                                <span x-show="!selected(batch)" class="hint">—</span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </template>
                <div x-show="!available.length" class="empty p-6">No batches are waiting for packing.</div>
                <div x-show="available.length && !filteredAvailable.length" class="empty p-6">No batches match the current search or filters.</div>
            </div>

            <!-- Bottom Save Action Bar -->
            <div class="p-4 bg-[#fafafc] border-t border-line space-y-2">
                <div x-show="hasMaterialShortage" class="rounded-lg bg-rose-50 border border-rose-300 p-3 text-xs text-rose-800">
                    <strong class="font-bold flex items-center gap-1.5">
                        <x-icon name="alert" class="h-4 w-4 text-rose-600"/>
                        Cannot pack items: Packaging materials out of stock or insufficient!
                    </strong>
                    <div class="mt-1" x-text="materialShortageMessage"></div>
                    <div class="mt-1.5">
                        <a href="{{ route('packing-materials.index') }}" target="_blank" class="underline font-bold text-rose-900">
                            Restock materials in inventory &rarr;
                        </a>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="text-xs text-muted">
                        <span class="font-bold text-ink" x-text="rows.length + ' batches selected'"></span>
                        <span x-show="totalPackedPieces > 0">
                            · Total to pack: <strong class="text-accent text-sm" x-text="totalPackedPieces.toLocaleString() + ' pieces (' + totalPackets + ' packets)'"></strong>
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <a class="btn btn-secondary" href="{{ route('packing-jobs.index') }}">বাতিল · Cancel</a>
                        <button class="btn btn-primary" :disabled="!rows.length || totalPackedPieces === 0 || hasMaterialShortage">
                            {{ $job->exists ? 'আপডেট করুন · Update Packing' : 'সেভ করুন · Save Packing' }}
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </form>

    <script>
        function packingForm(config) {
            return {
                available: config.available || [],
                rows: config.rows || [],
                materials: config.materials || [],
                lotsMeta: config.lots || [],
                search: '',
                lotFilter: '',
                diaFilter: '',
                colorFilter: '',

                toggleLotMaterial(lotMeta, matId, checked) {
                    if (!lotMeta.selected_material_ids) {
                        lotMeta.selected_material_ids = [];
                    }
                    if (checked && !lotMeta.selected_material_ids.includes(matId)) {
                        lotMeta.selected_material_ids.push(matId);
                    } else if (!checked) {
                        lotMeta.selected_material_ids = lotMeta.selected_material_ids.filter(id => id !== matId);
                    }
                },

                get requiredMaterials() {
                    const req = {}; // { matId: { material, needed } }
                    if (!this.rows.length) return req;

                    const lotPieces = {};
                    const lotPackets = {};
                    const lotPacketMats = {};
                    const lotSizePieces = {};

                    this.rows.forEach(r => {
                        const batch = this.available.find(b => b.group_key === r.group_key);
                        const lotId = batch ? batch.lot_id : (r.group_key ? parseInt(r.group_key.split(':')[0]) : null);
                        if (!lotId) return;

                        const pcs = (Number(r.dozens) || 0) * 12 + (Number(r.pieces) || 0);
                        if (pcs <= 0) return;

                        const pkts = Math.floor(pcs / 6);
                        const loose = pcs % 6;
                        const pktMats = pkts + (loose > 0 ? 1 : 0);
                        const size = r.size || (batch ? batch.suggested_size : 'Unspecified');

                        lotPieces[lotId] = (lotPieces[lotId] || 0) + pcs;
                        lotPackets[lotId] = (lotPackets[lotId] || 0) + pkts;
                        lotPacketMats[lotId] = (lotPacketMats[lotId] || 0) + pktMats;
                        if (!lotSizePieces[lotId]) lotSizePieces[lotId] = {};
                        lotSizePieces[lotId][size] = (lotSizePieces[lotId][size] || 0) + pcs;
                    });

                    Object.keys(lotPieces).forEach(lotIdStr => {
                        const lotId = parseInt(lotIdStr);
                        const totalPcs = lotPieces[lotId];
                        const lotMeta = this.lotsMeta.find(l => l.id === lotId);
                        const assignedIds = lotMeta && lotMeta.selected_material_ids ? lotMeta.selected_material_ids : [];

                        // If user has not assigned any materials to this lot yet, don't invent required materials
                        if (!assignedIds.length) {
                            return;
                        }

                        // Poly Bag
                        let polyBags = this.materials.filter(m => m.category === 'poly_bag' && assignedIds.includes(m.id));
                        polyBags.forEach(pb => {
                            if (!req[pb.id]) req[pb.id] = { material: pb, needed: 0 };
                            req[pb.id].needed += totalPcs;
                        });

                        // Size Stickers
                        const sizes = lotSizePieces[lotId] || {};
                        Object.keys(sizes).forEach(sizeCode => {
                            const count = sizes[sizeCode];
                            if (count <= 0) return;

                            let stickers = this.materials.filter(m => m.category === 'size_sticker' && m.size_code === sizeCode && assignedIds.includes(m.id));
                            if (!stickers.length) {
                                stickers = this.materials.filter(m => m.category === 'size_sticker' && assignedIds.includes(m.id));
                            }
                            stickers.forEach(s => {
                                if (!req[s.id]) req[s.id] = { material: s, needed: 0 };
                                req[s.id].needed += count;
                            });
                        });

                        // Other Stickers
                        let otherStickers = this.materials.filter(m => m.category === 'other_sticker' && assignedIds.includes(m.id));
                        otherStickers.forEach(os => {
                            if (!req[os.id]) req[os.id] = { material: os, needed: 0 };
                            req[os.id].needed += totalPcs;
                        });

                        // Packet Material
                        const pMatsNeeded = lotPacketMats[lotId] || 0;
                        if (pMatsNeeded > 0) {
                            let pktMats = this.materials.filter(m => m.category === 'packet_material' && assignedIds.includes(m.id));
                            pktMats.forEach(pm => {
                                if (!req[pm.id]) req[pm.id] = { material: pm, needed: 0 };
                                req[pm.id].needed += pMatsNeeded;
                            });
                        }
                    });

                    return req;
                },

                get materialShortages() {
                    const shortages = [];
                    const req = this.requiredMaterials;
                    Object.keys(req).forEach(matId => {
                        const item = req[matId];
                        const available = Number(item.material.balance || 0);
                        if (available < item.needed) {
                            shortages.push({
                                name: item.material.name,
                                category: item.material.category.replace('_', ' '),
                                needed: item.needed,
                                available: available,
                                shortfall: item.needed - available,
                            });
                        }
                    });
                    return shortages;
                },

                get hasMaterialShortage() {
                    return this.materialShortages.length > 0;
                },

                get materialShortageMessage() {
                    if (!this.hasMaterialShortage) return '';
                    return this.materialShortages.map(s => `${s.name} (${s.category}): needs ${s.needed}, only ${s.available} in stock (shortfall: ${s.shortfall})`).join('; ');
                },

                get lots() {
                    return [...new Set(this.available.map(r => r.lot))].sort();
                },
                get dias() {
                    return [...new Set(this.available.map(r => r.dia))].sort((a,b) => a-b);
                },
                get colors() {
                    return [...new Set(this.available.map(r => r.color))].sort();
                },
                get filteredAvailable() {
                    return this.available.filter(r => {
                        const s = this.search.toLowerCase();
                        const matchSearch = !s || r.lot.toLowerCase().includes(s) || r.color.toLowerCase().includes(s) || String(r.dia).includes(s);
                        const matchLot = !this.lotFilter || r.lot === this.lotFilter;
                        const matchDia = !this.diaFilter || String(r.dia) === String(this.diaFilter);
                        const matchColor = !this.colorFilter || r.color === this.colorFilter;
                        return matchSearch && matchLot && matchDia && matchColor;
                    });
                },
                get colorGroups() {
                    const groups = {};
                    this.filteredAvailable.forEach(r => {
                        if (!groups[r.color]) {
                            groups[r.color] = { color: r.color, rows: [] };
                        }
                        groups[r.color].rows.push(r);
                    });
                    return Object.values(groups);
                },
                selected(batch) {
                    return this.rows.some(r => r.group_key === batch.group_key);
                },
                selectedRow(batch) {
                    return this.rows.find(r => r.group_key === batch.group_key) || {};
                },
                rowIndex(batch) {
                    return this.rows.findIndex(r => r.group_key === batch.group_key);
                },
                toggle(batch) {
                    const idx = this.rowIndex(batch);
                    if (idx >= 0) {
                        this.rows.splice(idx, 1);
                    } else {
                        this.rows.push({
                            group_key: batch.group_key,
                            size: batch.suggested_size || '',
                            dozens: batch.dozens || 0,
                            pieces: batch.pieces || 0,
                            rejected_pieces: 0,
                        });
                    }
                },
                allSelected(items) {
                    return items.length > 0 && items.every(i => this.selected(i));
                },
                partiallySelected(items) {
                    const count = items.filter(i => this.selected(i)).length;
                    return count > 0 && count < items.length;
                },
                toggleAll(items, checked) {
                    items.forEach(item => {
                        const isSel = this.selected(item);
                        if (checked && !isSel) {
                            this.toggle(item);
                        } else if (!checked && isSel) {
                            this.toggle(item);
                        }
                    });
                },
                rowPieces(batch) {
                    const r = this.selectedRow(batch);
                    if (!r.group_key) return 0;
                    return (Number(r.dozens) || 0) * 12 + (Number(r.pieces) || 0);
                },
                rowPackets(batch) {
                    return Math.floor(this.rowPieces(batch) / 6);
                },
                get totalPackedPieces() {
                    return this.rows.reduce((sum, r) => sum + ((Number(r.dozens) || 0) * 12 + (Number(r.pieces) || 0)), 0);
                },
                get totalPackets() {
                    return Math.floor(this.totalPackedPieces / 6);
                },
                get totalLoosePieces() {
                    return this.totalPackedPieces % 6;
                },
                get totalPacketMaterials() {
                    return this.totalPackets + (this.totalLoosePieces > 0 ? 1 : 0);
                },
                get totalDozens() {
                    return (this.totalPackedPieces / 12).toFixed(3);
                },
                get sizeBreakdown() {
                    const breakdown = {};
                    this.rows.forEach(r => {
                        const pcs = (Number(r.dozens) || 0) * 12 + (Number(r.pieces) || 0);
                        if (pcs > 0) {
                            const size = r.size || 'Unspecified';
                            breakdown[size] = (breakdown[size] || 0) + pcs;
                        }
                    });
                    return breakdown;
                },
                get otherStickersCount() {
                    return this.materials.filter(m => m.category === 'other_sticker').length;
                },
                getMaterialStock(category, size = null) {
                    if (size) {
                        return this.materials.find(m => m.category === category && m.size_code === size) || this.materials.find(m => m.category === category);
                    }
                    return this.materials.find(m => m.category === category);
                }
            };
        }
    </script>
</x-app-layout>
