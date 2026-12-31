{{-- Global Bangla Excel Preview & Export Modal --}}
<div x-data
     x-show="$store.excel.open"
     x-cloak
     @keydown.escape.window="$store.excel.close()"
     class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-3 sm:p-6 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="excel-preview-title">
    <div @click.outside="$store.excel.close()"
         class="flex max-h-[92vh] w-full max-w-6xl flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">

        {{-- Top Crimson-to-Blue Brand Stripe --}}
        <div class="h-1 w-full shrink-0 bg-gradient-to-r from-[#d70a46] via-[#d70a46] to-[#0a3f8f]"></div>

        {{-- Modal Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-canvas/50 px-5 py-3.5">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#eef3dc] text-[#3a4a00] border border-[#ccd994]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <path d="M8 13h2l2 3 2-3h2"/>
                        <path d="M8 17h8"/>
                    </svg>
                </span>
                <div>
                    <h2 id="excel-preview-title" class="text-base font-extrabold text-ink">
                        এক্সেল প্রিভিউ ও ডাউনলোড · Excel Preview
                    </h2>
                    <p class="text-xs text-muted">
                        ডাউনলোড করার আগে নিচে দেখে নিন ফাইলে কেমন দেখাবে। অপ্রয়োজনীয় কলাম টিক তুলে বাদ দিতে পারেন।
                    </p>
                </div>
            </div>
            <button type="button" @click="$store.excel.close()" class="btn btn-secondary btn-xs" aria-label="Close preview">
                বন্ধ করুন &times;
            </button>
        </div>

        {{-- Settings & Column Picker --}}
        <div class="border-b border-line bg-surface px-5 py-3 space-y-3 shrink-0">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <label class="field flex-1 min-w-[240px] max-w-md">
                    <span>রিপোর্টের নাম · Report Title (এক্সেল ফাইলের নাম)</span>
                    <input type="text" x-model="$store.excel.title" class="font-semibold">
                </label>

                <div class="flex flex-wrap items-center gap-4">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-canvas/50 px-3 py-1.5 text-xs font-semibold text-ink hover:border-accent">
                        <input type="checkbox" x-model="$store.excel.includeHeader" class="h-4 w-4 rounded border-line text-accent">
                        <span>{{ config('brand.name') }} নাম ও ঠিকানা সহ · Include Shop Header</span>
                    </label>
                    <span class="pill text-xs font-semibold">
                        মোট সারি · Rows: <strong class="ml-1 text-ink" x-text="$store.excel.totalRowsCount()"></strong>
                    </span>
                </div>
            </div>

            {{-- Column toggles for single-table preview --}}
            <template x-if="$store.excel.sections.length === 1 && $store.excel.sections[0].headers.length">
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    <span class="text-[11px] font-semibold text-muted mr-1">কলাম বাছাই · Columns:</span>
                    <template x-for="(col, cIdx) in $store.excel.sections[0].headers" :key="cIdx">
                        <button type="button"
                                @click="$store.excel.toggleColumn(0, cIdx)"
                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition"
                                :class="col.enabled ? 'border-[#a7bc51] bg-[#eef3dc] text-[#222800] font-semibold' : 'border-line bg-canvas/60 text-muted line-through'">
                            <span x-text="col.enabled ? '✓' : '+'"></span>
                            <span x-text="col.label"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>

        {{-- Live Spreadsheet Paper Preview --}}
        <div class="flex-1 overflow-auto bg-[#e9eaef] p-4 sm:p-6">
            <div class="mx-auto max-w-full rounded-xl border border-line bg-white p-5 shadow-sm">
                {{-- Optional Fahim Product Letterhead --}}
                <template x-if="$store.excel.includeHeader">
                    <div class="mb-4 border-b-2 border-[#526500] pb-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset(config('brand.logo')) }}" alt="{{ config('brand.name') }}" class="h-10 w-auto">
                            <div>
                                <div class="text-base font-extrabold text-ink">{{ config('brand.name') }}</div>
                                <div class="text-[11px] text-muted">{{ config('brand.tagline') }}</div>
                                <div class="text-[11px] text-muted">{{ config('brand.address') }} &middot; Tel: {{ config('brand.telephone') }} &middot; Mob: {{ config('brand.mobile') }}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-[#526500]" x-text="$store.excel.title"></div>
                            <div class="text-[11px] text-muted">তারিখ: {{ now()->format('d/m/Y') }}</div>
                        </div>
                    </div>
                </template>

                {{-- Empty state --}}
                <template x-if="$store.excel.totalRowsCount() === 0">
                    <div class="py-10 text-center text-sm text-muted">
                        এই টেবিলে এখনো কোনো তথ্য নেই · No data rows available to export.
                    </div>
                </template>

                {{-- Preview Tables --}}
                <template x-for="(sec, sIdx) in $store.excel.sections" :key="sIdx">
                    <div class="mb-5 last:mb-0">
                        <template x-if="$store.excel.sections.length > 1">
                            <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-ink" x-text="sec.title"></h3>
                        </template>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-xs">
                                <thead>
                                    <tr>
                                        <template x-for="(col, cIdx) in sec.headers" :key="cIdx">
                                            <th x-show="col.enabled"
                                                class="border border-[#bfc6a8] bg-[#eef3dc] px-3 py-2 font-bold text-ink whitespace-nowrap"
                                                :class="col.align === 'right' ? 'text-right' : (col.align === 'center' ? 'text-center' : 'text-left')"
                                                x-text="col.label">
                                            </th>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="(row, rIdx) in sec.rows" :key="rIdx">
                                        <tr :class="rIdx % 2 === 1 ? 'bg-[#f8f9fb]' : 'bg-white'">
                                            <template x-for="(col, cIdx) in sec.headers" :key="cIdx">
                                                <td x-show="col.enabled"
                                                    class="border border-[#d7dae2] px-3 py-2 align-top text-ink"
                                                    :class="(row[col.index]?.align || col.align) === 'right' ? 'text-right tabular-nums' : ((row[col.index]?.align || col.align) === 'center' ? 'text-center' : 'text-left')">
                                                    <template x-for="(line, lIdx) in (row[col.index]?.lines || ['—'])" :key="lIdx">
                                                        <div :class="lIdx > 0 ? 'text-[11px] text-muted' : ''" x-text="line"></div>
                                                    </template>
                                                </td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                                <template x-if="sec.footers && sec.footers.length">
                                    <tfoot>
                                        <template x-for="(fRow, fIdx) in sec.footers" :key="fIdx">
                                            <tr>
                                                <template x-for="(col, cIdx) in sec.headers" :key="cIdx">
                                                    <td x-show="col.enabled"
                                                        class="border border-[#bfc6a8] bg-[#eef3dc] px-3 py-2 font-bold text-ink"
                                                        :class="(fRow[col.index]?.align || col.align) === 'right' ? 'text-right tabular-nums' : ((fRow[col.index]?.align || col.align) === 'center' ? 'text-center' : 'text-left')">
                                                        <template x-for="(line, lIdx) in (fRow[col.index]?.lines || [''])" :key="lIdx">
                                                            <div x-text="line"></div>
                                                        </template>
                                                    </td>
                                                </template>
                                            </tr>
                                        </template>
                                    </tfoot>
                                </template>
                            </table>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Modal Footer Actions --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-canvas/60 px-5 py-3.5 shrink-0">
            <span class="text-xs text-muted">
                সহজ টিপস: <strong>এক্সেল (.xls)</strong> ডাউনলোড করলে বাংলা লেখা ও ঘরের দাগ সুন্দরভাবে দেখাবে।
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="$store.excel.close()" class="btn btn-secondary">
                    বন্ধ করুন · Close
                </button>
                <button type="button" @click="$store.excel.printPreview()" class="btn btn-secondary" :disabled="$store.excel.totalRowsCount() === 0">
                    প্রিন্ট · Print
                </button>
                <button type="button" @click="$store.excel.downloadCsv()" class="btn btn-secondary" :disabled="$store.excel.totalRowsCount() === 0">
                    CSV ডাউনলোড
                </button>
                <button type="button" @click="$store.excel.downloadExcel()" class="btn btn-primary" :disabled="$store.excel.totalRowsCount() === 0">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    এক্সেল ডাউনলোড (.xls) · Download Excel
                </button>
            </div>
        </div>
    </div>
</div>
