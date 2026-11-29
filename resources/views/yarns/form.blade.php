<x-app-layout>
<x-slot name="header"><x-page-heading :title="$yarn->exists ? 'Edit yarn · সুতা পরিবর্তন' : 'Add yarn · নতুন সুতা'"><a class="btn btn-secondary" href="{{ route('yarns.index') }}">Back · ফিরে যান</a></x-page-heading></x-slot>
<form class="max-w-4xl" method="POST" action="{{ $yarn->exists ? route('yarns.update',$yarn) : route('yarns.store') }}" x-data="yarnForm(@js($form))">@csrf @if($yarn->exists) @method('PUT') @endif
    <div class="panel divide-y divide-line overflow-hidden">
        <div class="grid gap-5 p-6 sm:grid-cols-4">
            <label class="field">Date · তারিখ<input required name="movement_date" type="date" value="{{ old('movement_date', $yarnDate ?? now()->toDateString()) }}"></label>
            <label class="field">Yarn name · সুতার নাম<input required name="name" type="text" value="{{ old('name',$yarn->name) }}" placeholder="Sudan"></label>
            <label class="field">Yarn type · সুতার ধরন<input required name="yarn_type" type="text" value="{{ old('yarn_type',$yarn->yarn_type) }}" placeholder="34 Single"></label>
            <label class="field">Origin · দেশ<input required name="country_of_origin" type="text" value="{{ old('country_of_origin',$yarn->country_of_origin) }}" placeholder="India"></label>
        </div>

        @unless($yarn->exists)
        <div class="grid gap-5 p-6 sm:grid-cols-3">
            <div>
                <label class="field">Total quantity · মোট ওজন
                    <div class="flex gap-2">
                        <input required type="text" inputmode="decimal" x-model="quantityText" @input="quantityChanged($event.target.value)" aria-label="Total quantity" class="min-w-0 flex-1" placeholder="0">
                        <select x-model="weightUnit" @change="refreshQuantity()" aria-label="Quantity unit"><option value="lb">lb</option><option value="kg">kg</option></select>
                    </div>
                </label>
                <input type="hidden" name="initial_kg" :value="kg">
            </div>
            <div>
                <label class="field">Total bags · মোট ব্যাগ
                    <div class="flex gap-2">
                        <input type="text" inputmode="decimal" x-model="bagsText" @input="bagsChanged($event.target.value)" placeholder="0" aria-label="Total number of bags" class="min-w-0 flex-1">
                        <span class="self-center text-sm text-muted">ব্যাগ</span>
                    </div>
                </label>
            </div>
            <div>
                <label class="field">Bag size · ব্যাগের ওজন
                    <div class="flex gap-2">
                        <input type="text" inputmode="decimal" x-model="bag" @input="bagChanged()" class="min-w-0 flex-1" aria-label="Bag size amount" placeholder="100">
                        <select x-model="bagUnit" @change="refreshBag()" aria-label="Bag size unit"><option value="lb">lb</option><option value="kg">kg</option></select>
                    </div>
                </label>
                <input type="hidden" name="bag_size_kg" :value="bagKg">
                <input type="hidden" name="bag_size_unit" :value="bagKg ? bagUnit : ''">
            </div>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div>
                <label class="field">Price ({{ $currency }}) · দাম
                    <div class="flex gap-2">
                        <input required type="text" inputmode="decimal" x-model="price" @input="priceChanged()" class="min-w-0 flex-1" aria-label="Price amount" placeholder="0.00">
                        <select x-model="unit" @change="refreshPrice()" name="price_unit" aria-label="Price unit"><option value="lb">per lb</option><option value="kg">per kg</option></select>
                    </div>
                </label>
                <input type="hidden" name="price_per_kg" :value="priceKg">
            </div>
            <div>
                <label class="field">Total price ({{ $currency }}) · মোট টাকা
                    <input type="text" inputmode="decimal" x-model="totalPriceText" @input="totalPriceChanged($event.target.value)" placeholder="0.00" aria-label="Total price">
                </label>
            </div>
        </div>

        <div class="grid gap-4 bg-canvas/60 px-6 py-4 sm:grid-cols-3">
            <div>
                <div class="text-xs font-medium text-muted">মোট ওজন · Total quantity</div>
                <div class="mt-1 text-lg font-semibold"><span x-text="quantityText || '0'"></span> <span class="text-sm font-normal text-muted" x-text="weightUnit"></span></div>
                <div class="text-xs text-muted" x-show="weightUnit !== 'kg'" x-text="format(kg) + ' kg'"></div>
            </div>
            <div>
                <div class="text-xs font-medium text-muted">মোট ব্যাগ · Total bags</div>
                <div class="mt-1 text-lg font-semibold"><span x-text="bagsText || '0'"></span> <span class="text-sm font-normal text-muted">ব্যাগ</span></div>
                <div class="text-xs text-muted" x-show="hasPositiveBagKg()" x-text="bag + ' ' + bagUnit + ' / ব্যাগ'"></div>
            </div>
            <div>
                <div class="text-xs font-medium text-muted">সর্বমোট টাকা · Total price</div>
                <div class="mt-1 text-lg font-semibold"><span x-text="totalPriceText || '0.00'"></span> <span class="text-sm font-normal text-muted">{{ $currency }}</span></div>
                <div class="text-xs text-muted" x-show="hasPositivePriceKg()" x-text="format(priceFromKg(priceKg, 'kg'), 2) + ' {{ $currency }} / kg · ' + format(priceFromKg(priceKg, 'lb'), 2) + ' {{ $currency }} / lb'"></div>
            </div>
        </div>
        @else
        <div class="grid gap-5 p-6 sm:grid-cols-2">
            <div>
                <label class="field">Price ({{ $currency }}) · দাম
                    <div class="flex gap-2">
                        <input required type="text" inputmode="decimal" x-model="price" @input="priceChanged()" class="min-w-0 flex-1" aria-label="Price amount" placeholder="0.00">
                        <select x-model="unit" @change="refreshPrice()" name="price_unit" aria-label="Price unit"><option value="lb">per lb</option><option value="kg">per kg</option></select>
                    </div>
                </label>
                <input type="hidden" name="price_per_kg" :value="priceKg">
            </div>
            <div>
                <label class="field">Bag size · ব্যাগের ওজন
                    <div class="flex gap-2">
                        <input type="text" inputmode="decimal" x-model="bag" @input="bagChanged()" class="min-w-0 flex-1" aria-label="Bag size amount" placeholder="100">
                        <select x-model="bagUnit" @change="refreshBag()" aria-label="Bag size unit"><option value="lb">lb</option><option value="kg">kg</option></select>
                    </div>
                </label>
                <input type="hidden" name="bag_size_kg" :value="bagKg">
                <input type="hidden" name="bag_size_unit" :value="bagKg ? bagUnit : ''">
            </div>
        </div>
        @endunless

        <div class="p-6">
            <x-additional-costs-input
                :items="$yarn->additional_costs ?? []"
                :presets="['Carrying Cost', 'Labour Cost', 'Broker Cost']"
                title="সুতার অতিরিক্ত খরচ · Yarn Additional Costs (Optional)"
                subtitle="গাড়ি ভাড়া, লেবার, ব্রোকার বা অন্যান্য খরচ যোগ করুন · Carrying, labour, broker, or other yarn purchase costs."
                :currency="$currency"
            />
        </div>

        <div class="flex justify-end gap-3 px-6 py-4">
            <a class="btn btn-secondary" href="{{ route('yarns.index') }}">Cancel · বাতিল</a>
            <button class="btn btn-primary">{{ $yarn->exists ? 'Save · সংরক্ষণ করুন' : 'Create yarn · সংরক্ষণ করুন' }}</button>
        </div>
    </div>
</form>
</x-app-layout>
