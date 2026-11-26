<div class="space-y-8">
    <section class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">
            {{ __('owners.public.request.title') }}
        </h1>
        <p class="mt-2 max-w-2xl text-sm sm:text-base leading-relaxed text-stone-600">
            {{ __('owners.public.request.subtitle') }}
        </p>
    </section>

    @if ($submittedTrackingCode !== null)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 sm:p-8 shadow-sm space-y-5">
            <div>
                <h2 class="text-xl font-bold text-emerald-950">{{ __('owners.public.request.success_title') }}</h2>
                <p class="mt-1 text-sm text-emerald-800">{{ __('owners.public.request.success_message') }}</p>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-white p-4">
                <p class="text-xs font-semibold text-stone-500">{{ __('owners.public.submit.tracking_code_label') }}</p>
                <p class="mt-1 font-mono text-lg font-bold text-emerald-900" dir="ltr">{{ $submittedTrackingCode }}</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <a
                    href="{{ route('owners.track', ['code' => $submittedTrackingCode]) }}"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800 transition"
                >
                    {{ __('owners.public.submit.track_now') }}
                </a>
                <button
                    type="button"
                    wire:click="resetForm"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-stone-300 bg-white px-5 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50 transition"
                >
                    {{ __('owners.public.submit.submit_another') }}
                </button>
            </div>
        </section>
    @else
        <form wire:submit="submit" class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="ownerPhone" class="block text-sm font-semibold text-stone-800">
                        {{ __('owners.public.request.owner_phone') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                    </label>
                    <input id="ownerPhone" type="tel" dir="ltr" wire:model="ownerPhone" placeholder="01000000000" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-end focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                    @error('ownerPhone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="propertyCode" class="block text-sm font-semibold text-stone-800">
                        {{ __('owners.public.request.property_code') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                    </label>
                    <input id="propertyCode" type="text" dir="ltr" wire:model="propertyCode" placeholder="BS-000001" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-end uppercase focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                    @error('propertyCode') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="requestType" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.request_type') }}</label>
                    <select id="requestType" wire:model.live="requestType" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm">
                        @foreach ($changeTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('requestType') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="offerType" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.offer_type') }}</label>
                    <select id="offerType" wire:model="offerType" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm">
                        <option value="">{{ __('owners.public.request.offer_type_auto') }}</option>
                        @foreach ($offerTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($requestType === 'price_change')
                    <div class="sm:col-span-2">
                        <label for="newAskingPrice" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.new_asking_price') }}</label>
                        <input id="newAskingPrice" type="number" step="0.01" wire:model="newAskingPrice" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
                        @error('newAskingPrice') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                @if ($requestType === 'update_details')
                    <div class="sm:col-span-2">
                        <label for="newTitleAr" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.new_title_ar') }}</label>
                        <input id="newTitleAr" type="text" wire:model="newTitleAr" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="newDescriptionAr" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.new_description_ar') }}</label>
                        <textarea id="newDescriptionAr" rows="3" wire:model="newDescriptionAr" class="mt-1.5 block w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm"></textarea>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.request.notes') }}</label>
                    <textarea id="notes" rows="3" wire:model="notes" class="mt-1.5 block w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm"></textarea>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-amber-800 px-8 py-3 text-sm font-bold text-white shadow-sm hover:bg-amber-900 disabled:opacity-60 transition"
                >
                    {{ __('owners.public.request.submit_button') }}
                </button>
            </div>
        </form>
    @endif
</div>
