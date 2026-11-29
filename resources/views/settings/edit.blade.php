<x-app-layout>
<x-slot name="header">
    <x-page-heading title="সেটিংস · Workspace Settings" subtitle="মাপ, মজুরি রেট এবং রঙের তালিকা সহজভাবে ঠিক করুন · Set units, rates, and colors.">
        <a class="btn btn-secondary" href="{{ route('profile.edit') }}">অ্যাকাউন্ট · Account</a>
    </x-page-heading>
</x-slot>

<div x-data="{ tab: 'units' }" class="space-y-4 max-w-5xl">
    <div class="stage-tabs" role="tablist">
        <button type="button" @click="tab = 'units'" :class="{ 'is-active': tab === 'units' }" class="stage-tab">
            <span class="stage-tab-num">১</span><span>মাপ ও ডায়া</span><span class="stage-tab-sub">Units &amp; DIA</span>
        </button>
        <button type="button" @click="tab = 'rates'" :class="{ 'is-active': tab === 'rates' }" class="stage-tab">
            <span class="stage-tab-num">২</span><span>মিল ও কাটিং রেট</span><span class="stage-tab-sub">Mill &amp; Cutting</span>
        </button>
        <button type="button" @click="tab = 'sewing'" :class="{ 'is-active': tab === 'sewing' }" class="stage-tab">
            <span class="stage-tab-num">৩</span><span>সুইং রেট ও ধাপ</span><span class="stage-tab-sub">Sewing</span>
        </button>
        <button type="button" @click="tab = 'colors'" :class="{ 'is-active': tab === 'colors' }" class="stage-tab">
            <span class="stage-tab-num">৪</span><span>রঙের তালিকা</span><span class="stage-tab-sub">Colors</span>
        </button>
    </div>

    <form x-show="tab !== 'colors'" class="panel overflow-hidden" method="POST" action="{{ route('settings.update') }}" x-data="{presets:@js(old('dia_presets',\App\Models\Setting::getValue('dia_presets',[32,34,36,40])))}">
        @csrf
        @method('PUT')

        {{-- TAB 1: UNITS & DIA --}}
        <div x-show="tab === 'units'">
            <div class="panel-head">
                <div>
                    <h2>মাপ ও ডায়া · Units &amp; DIA Presets</h2>
                    <span class="hint">সুতার ওজনের মাপ এবং ডায়া নম্বর ঠিক করুন।</span>
                </div>
            </div>
            <div class="grid gap-6 p-6 sm:grid-cols-2">
                <label class="field">
                    <span>ওজনের মাপ · Weight unit</span>
                    <select name="default_weight_unit">
                        @foreach(['lb'=>'পাউন্ড (lb)','kg'=>'কেজি (kg)'] as $unit=>$label)
                            <option value="{{ $unit }}" @selected(old('default_weight_unit',$defaultUnit)===$unit)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">সুতা পাউন্ড বা কেজিতে দেখাবে। কাপড় সবসময় কেজিতে থাকবে।</span>
                </label>

                <label class="field">
                    <span>টাকার নাম · Currency</span>
                    <input required type="text" name="currency_label" value="{{ old('currency_label',$currency) }}" maxlength="10">
                    <span class="hint">যেমন: ৳ বা টাকা</span>
                </label>

                <div class="field sm:col-span-2">
                    <label>ডায়া নম্বর · DIA presets</label>
                    <div class="flex flex-wrap gap-3">
                        <template x-for="(preset,i) in presets" :key="i">
                            <div class="flex items-center gap-1">
                                <input type="number" min="1" max="1000" required x-model="presets[i]" name="dia_presets[]" class="w-20 text-center font-semibold" :aria-label="'DIA preset '+(i+1)">
                                <button type="button" @click="presets.splice(i,1)" class="px-2 text-muted hover:text-rose-700" :aria-label="'Remove DIA preset '+preset">✕</button>
                            </div>
                        </template>
                        <button type="button" class="btn btn-secondary" @click="presets.push('')"><x-icon name="plus"/>নতুন ডায়া · Add DIA</button>
                    </div>
                    <span class="hint">কাজের সময় দ্রুত বাছাই করার জন্য ডায়া নম্বরগুলো এখানে রাখুন।</span>
                </div>
            </div>
        </div>

        {{-- TAB 2: MILL, CUTTING & EXTRA RATES --}}
        <div x-show="tab === 'rates'" x-cloak>
            <div class="panel-head">
                <div>
                    <h2>মিল, কাটিং ও অন্যান্য খরচ · Mill &amp; Cutting Rates</h2>
                    <span class="hint">আলাদা রেট না দেওয়া থাকলে এই রেট দিয়ে হিসাব হবে।</span>
                </div>
            </div>
            <div class="p-6 space-y-6">
                @php
                    $knitVal = old('default_knitting_rate_per_kg', $knittingRate);
                    $dyeVal = old('default_dyeing_rate_per_kg', $dyeingRate);
                @endphp
                <div x-data="{
                    factor: 0.45359237,
                    knitUnit: 'kg',
                    knitKg: @js((string) $knitVal),
                    knitDisplay: @js((string) $knitVal),
                    dyeUnit: 'kg',
                    dyeKg: @js((string) $dyeVal),
                    dyeDisplay: @js((string) $dyeVal),
                    toLbRate(kg) {
                        let n = parseFloat(kg);
                        return isNaN(n) || n <= 0 ? '0.00' : (n * this.factor).toFixed(2);
                    },
                    toKgRate(kg) {
                        let n = parseFloat(kg);
                        return isNaN(n) || n <= 0 ? '0.00' : n.toFixed(2);
                    },
                    setKnitUnit(u) {
                        if (this.knitUnit === u) return;
                        this.knitUnit = u;
                        let n = parseFloat(this.knitKg);
                        if (isNaN(n) || n <= 0) { this.knitDisplay = ''; return; }
                        this.knitDisplay = u === 'lb' ? (n * this.factor).toFixed(2) : n.toFixed(2);
                    },
                    updateKnit(val) {
                        this.knitDisplay = val;
                        let n = parseFloat(val);
                        if (val === '' || isNaN(n) || n < 0) { this.knitKg = ''; return; }
                        this.knitKg = this.knitUnit === 'lb' ? (n / this.factor).toFixed(2) : n.toFixed(2);
                    },
                    setDyeUnit(u) {
                        if (this.dyeUnit === u) return;
                        this.dyeUnit = u;
                        let n = parseFloat(this.dyeKg);
                        if (isNaN(n) || n <= 0) { this.dyeDisplay = ''; return; }
                        this.dyeDisplay = u === 'lb' ? (n * this.factor).toFixed(2) : n.toFixed(2);
                    },
                    updateDye(val) {
                        this.dyeDisplay = val;
                        let n = parseFloat(val);
                        if (val === '' || isNaN(n) || n < 0) { this.dyeKg = ''; return; }
                        this.dyeKg = this.dyeUnit === 'lb' ? (n / this.factor).toFixed(2) : n.toFixed(2);
                    }
                }">
                    <div class="mb-3">
                        <h3 class="text-sm font-semibold text-ink">নিটিং ও ডাইং রেট (ডিফল্ট · KG বা LB) · Default Knitting &amp; Dyeing Rates</h3>
                        <p class="text-xs text-muted mt-0.5">
                            নিটিং বা ডাইং এন্ট্রির সময় লটের আলাদা রেট না দিলে এই ডিফল্ট রেট দিয়ে হিসাব হবে। প্রতি কেজি (KG) অথবা প্রতি পাউন্ড (LB) যেকোনো এককে রেট দিন।
                        </p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="field">
                            <span class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#50525d]">
                                <span x-text="'নিটিং রেট / ' + (knitUnit === 'lb' ? 'পাউন্ড' : 'কেজি') + ' ({{ $currency }}) · Knitting'"></span>
                                <span class="flex gap-1 text-[10px] font-normal">
                                    <button type="button" @click="setKnitUnit('kg')" :class="knitUnit === 'kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">KG</button>
                                    <button type="button" @click="setKnitUnit('lb')" :class="knitUnit === 'lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">LB</button>
                                </span>
                            </span>
                            <input type="number" step="0.01" min="0" x-model="knitDisplay" @input="updateKnit($event.target.value)" :placeholder="knitUnit === 'lb' ? '0.00 / lb' : '0.00 / kg'" aria-label="Default knitting rate">
                            <input type="hidden" name="default_knitting_rate_per_kg" :value="knitKg">
                            <span class="hint" x-show="parseFloat(knitKg) > 0" x-text="'≈ {{ $currency }}' + toKgRate(knitKg) + ' / kg · {{ $currency }}' + toLbRate(knitKg) + ' / lb'"></span>
                        </div>
                        <div class="field">
                            <span class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#50525d]">
                                <span x-text="'ডাইং রেট / ' + (dyeUnit === 'lb' ? 'পাউন্ড' : 'কেজি') + ' ({{ $currency }}) · Dyeing'"></span>
                                <span class="flex gap-1 text-[10px] font-normal">
                                    <button type="button" @click="setDyeUnit('kg')" :class="dyeUnit === 'kg' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">KG</button>
                                    <button type="button" @click="setDyeUnit('lb')" :class="dyeUnit === 'lb' ? 'rounded bg-accent-soft px-2 py-0.5 text-accent font-semibold' : 'px-2 py-0.5 text-muted hover:text-ink'">LB</button>
                                </span>
                            </span>
                            <input type="number" step="0.01" min="0" x-model="dyeDisplay" @input="updateDye($event.target.value)" :placeholder="dyeUnit === 'lb' ? '0.00 / lb' : '0.00 / kg'" aria-label="Default dyeing rate">
                            <input type="hidden" name="default_dyeing_rate_per_kg" :value="dyeKg">
                            <span class="hint" x-show="parseFloat(dyeKg) > 0" x-text="'≈ {{ $currency }}' + toKgRate(dyeKg) + ' / kg · {{ $currency }}' + toLbRate(dyeKg) + ' / lb'"></span>
                        </div>
                    </div>
                </div>

                <div class="border-t border-line pt-5">
                    <h3 class="text-sm font-semibold text-ink mb-3">কাটিং মজুরি (প্রতি ডজন) · Cutting per dozen</h3>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="field">
                            <span>বডি কাটিং / ডজন ({{ $currency }}) · Body</span>
                            <input type="number" step="0.01" min="0" name="cutting_rates[body]" value="{{ old('cutting_rates.body', $cuttingRates['body'] ?? '0') }}">
                        </label>
                        <label class="field">
                            <span>আন্ডারপ্যান্টস কাটিং / ডজন ({{ $currency }}) · Underpants</span>
                            <input type="number" step="0.01" min="0" name="cutting_rates[cutting]" value="{{ old('cutting_rates.cutting', $cuttingRates['cutting'] ?? ($cuttingRates['body'] ?? '0')) }}">
                        </label>
                        <label class="field">
                            <span>নেক কাটিং / ডজন ({{ $currency }}) · Neck</span>
                            <input type="number" step="0.01" min="0" name="cutting_rates[neck]" value="{{ old('cutting_rates.neck', $cuttingRates['neck'] ?? '0') }}">
                        </label>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: SEWING RATES & UNDERPANTS STEPS --}}
        <div x-show="tab === 'sewing'" x-cloak>
            <div class="panel-head">
                <div>
                    <h2>সুইং রেট ও ধাপ · Sewing Rates &amp; Steps</h2>
                    <span class="hint">প্রতি ডজনের সুইং মজুরি ও আন্ডারপ্যান্টস কাজের ধাপ ঠিক করুন।</span>
                </div>
            </div>
            <div class="p-6 space-y-6">
                <div>
                    <h3 class="text-sm font-semibold text-ink mb-3">স্যান্ডো সুইং ও আয়রন রেট (প্রতি ডজন) · Sando per dozen</h3>
                    <div class="grid gap-4 grid-cols-2 sm:grid-cols-4">
                        @php
                            $stations = [
                                'fold' => 'ফোল্ড · Fold',
                                'lock' => 'লক · Lock',
                                'down' => 'ডাউন · Down',
                                'neck_join' => 'নেক জয়েন · Neck Join',
                                'neck_finishing' => 'নেক ফিনিশিং · Neck Fin.',
                                'qc_phase_1' => 'কিউসি ১ · QC 1',
                                'iron' => 'আয়রন · Iron',
                                'qc_phase_2' => 'কিউসি ২ · QC 2',
                            ];
                        @endphp
                        @foreach($stations as $sKey => $sLabel)
                            <label class="field">
                                <span>{{ $sLabel }} ({{ $currency }})</span>
                                <input type="number" step="0.01" min="0" name="sewing_rates[{{ $sKey }}]" value="{{ old('sewing_rates.'.$sKey, $sewingRates[$sKey] ?? '0') }}">
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-line pt-5" x-data="{
                    groups: @js($underpantsSteps),
                    addStep(group) {
                        if (!this.groups[group]) this.groups[group] = [];
                        if (this.groups[group].length >= 12) return;
                        this.groups[group].push({
                            key: group + '_' + (this.groups[group].length + 1),
                            label: 'Step ' + (this.groups[group].length + 1),
                            rate: '10.00'
                        });
                    },
                    removeStep(group, idx) {
                        this.groups[group].splice(idx, 1);
                    },
                    moveStep(group, fromIdx, toIdx) {
                        if (toIdx < 0 || toIdx >= this.groups[group].length) return;
                        const item = this.groups[group].splice(fromIdx, 1)[0];
                        this.groups[group].splice(toIdx, 0, item);
                    }
                }">
                    <div class="mb-3">
                        <h3 class="text-sm font-semibold text-ink">আন্ডারপ্যান্টস (বক্সার) সুইং ধাপ ও রেট · Underpants Steps</h3>
                        <p class="text-xs text-muted">ওভারলক এবং লক (ইলাস্টিক জয়েন সহ) — প্রতিটি ভাগের কাজের ধাপ এবং প্রতি ডজন রেট দিন।</p>
                    </div>

                    @php
                        $underpantsGroups = [
                            'over_lock' => ['title' => '১. ওভারলক · Over Lock', 'placeholder' => 'যেমন: Crotch Overlock'],
                            'lock' => ['title' => '২. লক (ইলাস্টিক জয়েন সহ) · Lock (incl. Elastic Join)', 'placeholder' => 'যেমন: Front Lock / Waist Elastic Join'],
                        ];
                    @endphp
                    <div class="grid gap-5 md:grid-cols-2">
                        @foreach($underpantsGroups as $groupKey => $groupMeta)
                            <div class="rounded-xl border border-line bg-raised/40 p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-xs text-ink">{{ $groupMeta['title'] }}</span>
                                    <button type="button" class="btn btn-secondary btn-xs" @click="addStep('{{ $groupKey }}')" :disabled="groups.{{ $groupKey }}?.length >= 12">+ যোগ করুন</button>
                                </div>
                                <div class="space-y-2 mt-3">
                                    <template x-for="(step, idx) in (groups.{{ $groupKey }} || [])" :key="idx">
                                        <div class="bg-surface p-2.5 rounded-lg border border-line space-y-1.5">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono text-[10px] text-muted w-4" x-text="idx + 1"></span>
                                                <input type="hidden" :name="'underpants_sewing_steps[{{ $groupKey }}]['+idx+'][key]'" :value="step.key">
                                                <input type="text" required class="text-xs py-1 px-2 border border-line rounded flex-1" :name="'underpants_sewing_steps[{{ $groupKey }}]['+idx+'][label]'" x-model="step.label" placeholder="{{ $groupMeta['placeholder'] }}">
                                                <div class="flex flex-col">
                                                    <button type="button" class="text-[10px] text-muted hover:text-ink leading-none px-1" @click="moveStep('{{ $groupKey }}', idx, idx - 1)" :disabled="idx === 0">▲</button>
                                                    <button type="button" class="text-[10px] text-muted hover:text-ink leading-none px-1" @click="moveStep('{{ $groupKey }}', idx, idx + 1)" :disabled="idx === groups.{{ $groupKey }}.length - 1">▼</button>
                                                </div>
                                                <button type="button" class="text-xs text-danger hover:text-red-700 px-1" @click="removeStep('{{ $groupKey }}', idx)">&times;</button>
                                            </div>
                                            <div class="flex items-center justify-between gap-2 pl-5 pt-1 border-t border-line/60">
                                                <span class="text-[11px] text-muted font-medium">রেট / ডজন ({{ $currency }})</span>
                                                <input type="number" step="0.01" min="0" class="text-xs py-0.5 px-2 w-24 text-right border border-line rounded" :name="'underpants_sewing_steps[{{ $groupKey }}]['+idx+'][rate]'" x-model="step.rate" placeholder="0.00">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end border-t border-line bg-canvas/40 px-6 py-4">
            <button class="btn btn-primary">সেভ করুন · Save Settings</button>
        </div>
    </form>

    {{-- TAB 4: COLORS --}}
    <div x-show="tab === 'colors'" x-cloak class="panel overflow-hidden">
        <div class="panel-head">
            <div>
                <h2>রঙের তালিকা · Colors</h2>
                <span class="hint">ডাইং করার সময় নতুন রঙ তৈরি হয়। এখান থেকে নাম বা রঙ কোড ঠিক করতে পারবেন।</span>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>রঙের নাম · Name</th>
                        <th>রঙ কোড · Hex</th>
                        <th>নাম বদলান / মেশান · Rename / Merge</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($colors as $color)
                        <tr>
                            <td class="font-medium">{{ $color->name }}</td>
                            <td>
                                @if($color->hex)
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="h-3 w-3 rounded-full border border-line" style="background-color: {{ $color->hex }}"></span>
                                        <span class="font-mono text-xs">{{ $color->hex }}</span>
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('settings.color',$color) }}" class="flex flex-wrap items-center gap-2" x-data @submit="if($el.target_id.value && !confirm('এই রঙটি কি বাছাই করা রঙের সাথে মেশাবেন?')) $event.preventDefault()">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" required name="name" value="{{ $color->name }}" aria-label="Rename {{ $color->name }}">
                                    <input type="text" name="hex" value="{{ $color->hex }}" placeholder="#B8A15E" aria-label="Hex for {{ $color->name }}" style="min-width:100px;max-width:110px">
                                    <select name="target_id" aria-label="Merge {{ $color->name }} into">
                                        <option value="">শুধু নাম / কোড বদলান</option>
                                        @foreach($colorOptions->where('id','!=',$color->id) as $target)
                                            <option value="{{ $target->id }}">{{ $target->name }} এর সাথে মেশান</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-secondary">সেভ · Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty">প্রথম ডাইং কাজ করার পর এখানে রঙ দেখা যাবে।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-5">{{ $colors->links('components.pagination') }}</div>
    </div>
</div>
</x-app-layout>
