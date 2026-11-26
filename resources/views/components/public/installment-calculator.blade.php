@props([
    'initialPrice' => 2000000,
    'compact' => false,
    'maxPriceRoute' => true,
])

<div
    x-data="{
        price: {{ max(300000, (int) $initialPrice) }},
        downPercent: 20,
        years: 5,
        frequency: 'monthly',
        get downPayment() {
            return Math.round(this.price * (this.downPercent / 100));
        },
        get financedAmount() {
            return Math.max(0, this.price - this.downPayment);
        },
        get periodsCount() {
            return this.frequency === 'quarterly' ? this.years * 4 : this.years * 12;
        },
        get periodicAmount() {
            return Math.round(this.financedAmount / Math.max(1, this.periodsCount));
        },
        formatEgp(val) {
            return Number(val).toLocaleString('en-US');
        }
    }"
    class="rounded-3xl border border-[#E4DFD5] bg-white {{ $compact ? 'p-6' : 'p-6 sm:p-8' }} space-y-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EFECE5] pb-4">
        <div class="space-y-1">
            <span class="caption-3 text-[#8A622F]">{{ __('public.calculator.eyebrow') }}</span>
            <h3 class="heading-6 text-[#0E1111]">{{ __('public.calculator.title') }}</h3>
        </div>

        <div class="inline-flex rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-1">
            <button
                type="button"
                @click="frequency = 'monthly'"
                :class="frequency === 'monthly' ? 'bg-[#0D4A3E] text-white' : 'text-stone-700 hover:text-[#0E1111]'"
                class="min-h-9 rounded-lg px-3 py-1 caption-3 transition duration-300"
            >
                {{ __('public.calculator.monthly') }}
            </button>
            <button
                type="button"
                @click="frequency = 'quarterly'"
                :class="frequency === 'quarterly' ? 'bg-[#0D4A3E] text-white' : 'text-stone-700 hover:text-[#0E1111]'"
                class="min-h-9 rounded-lg px-3 py-1 caption-3 transition duration-300"
            >
                {{ __('public.calculator.quarterly') }}
            </button>
        </div>
    </div>

    <div class="space-y-5">
        @if (! $compact)
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="calc-price" class="caption-3 text-stone-700">{{ __('public.calculator.unit_price') }}</label>
                    <span class="font-mono body-4 text-[#0E1111]" dir="ltr">
                        <span x-text="formatEgp(price)"></span>
                        <span class="font-sans caption-4 text-stone-500">{{ __('public.card.egp') }}</span>
                    </span>
                </div>
                <input
                    id="calc-price"
                    type="range"
                    min="500000"
                    max="10000000"
                    step="50000"
                    x-model.number="price"
                    class="arch-slider w-full"
                >
            </div>
        @endif

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="calc-down-{{ $compact ? 'compact' : 'full' }}" class="caption-3 text-stone-700">{{ __('public.calculator.down_payment_percent') }}</label>
                <span class="font-mono body-4 text-[#0D4A3E]" dir="ltr">
                    <span x-text="downPercent"></span>% (<span x-text="formatEgp(downPayment)"></span> {{ __('public.card.egp') }})
                </span>
            </div>
            <input
                id="calc-down-{{ $compact ? 'compact' : 'full' }}"
                type="range"
                min="10"
                max="50"
                step="5"
                x-model.number="downPercent"
                class="arch-slider w-full"
            >
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label for="calc-years-{{ $compact ? 'compact' : 'full' }}" class="caption-3 text-stone-700">{{ __('public.calculator.years') }}</label>
                <span class="font-mono body-4 text-[#0E1111]" dir="ltr">
                    <span x-text="years"></span> {{ __('public.calculator.years_unit') }} (<span x-text="periodsCount"></span> {{ __('public.calculator.installments_unit') }})
                </span>
            </div>
            <input
                id="calc-years-{{ $compact ? 'compact' : 'full' }}"
                type="range"
                min="1"
                max="8"
                step="1"
                x-model.number="years"
                class="arch-slider w-full"
            >
        </div>
    </div>

    <div class="grid gap-3 rounded-2xl border border-[#E4DFD5] bg-[#F7F5F0] p-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-4 border border-[#E4DFD5]">
            <p class="caption-4 text-stone-500">{{ __('public.calculator.estimated_installment') }}</p>
            <p class="mt-1 heading-5 font-mono text-[#0D4A3E]" dir="ltr">
                <span x-text="formatEgp(periodicAmount)"></span>
                <span class="font-sans caption-3 text-stone-600">{{ __('public.card.egp') }}</span>
            </p>
        </div>
        <div class="rounded-xl bg-white p-4 border border-[#E4DFD5]">
            <p class="caption-4 text-stone-500">{{ __('public.calculator.financed_balance') }}</p>
            <p class="mt-1 title-2 font-mono text-[#0E1111]" dir="ltr">
                <span x-text="formatEgp(financedAmount)"></span>
                <span class="font-sans caption-4 text-stone-600">{{ __('public.card.egp') }}</span>
            </p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
        <p class="caption-5 max-w-md text-stone-500">{{ __('public.calculator.disclaimer') }}</p>

        @if ($maxPriceRoute)
            <a
                :href="'{{ route('public.installment') }}?maxPrice=' + price"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0D4A3E] px-5 py-2.5 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98]"
            >
                <span>{{ __('public.calculator.browse_matching') }}</span>
                <x-public.icon name="arrow-left" class="h-4 w-4" />
            </a>
        @else
            <a
                href="#viewing-form"
                class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0D4A3E] px-5 py-2.5 button-sm text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98]"
            >
                <span>{{ __('public.calculator.book_with_advisor') }}</span>
                <x-public.icon name="arrow-left" class="h-4 w-4" />
            </a>
        @endif
    </div>
</div>
