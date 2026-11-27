<div class="space-y-8">
    <section class="rounded-2xl border border-amber-200/80 bg-gradient-to-l from-amber-50 via-white to-stone-50 p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">
            {{ __('owners.public.submit.title') }}
        </h1>
        <p class="mt-2 max-w-2xl text-sm sm:text-base leading-relaxed text-stone-600">
            {{ __('owners.public.submit.subtitle') }}
        </p>
    </section>

    @if ($submittedTrackingCode !== null)
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 sm:p-8 shadow-sm space-y-5">
            <div>
                <h2 class="text-xl font-bold text-emerald-950">{{ __('owners.public.submit.success_title') }}</h2>
                <p class="mt-1 text-sm text-emerald-800">{{ __('owners.public.submit.success_message') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-emerald-200 bg-white p-4">
                    <p class="text-xs font-semibold text-stone-500">{{ __('owners.public.submit.tracking_code_label') }}</p>
                    <p class="mt-1 font-mono text-lg font-bold text-emerald-900" dir="ltr">{{ $submittedTrackingCode }}</p>
                </div>
                @if ($submittedPropertyCode !== null)
                    <div class="rounded-xl border border-emerald-200 bg-white p-4">
                        <p class="text-xs font-semibold text-stone-500">{{ __('owners.public.submit.property_code_label') }}</p>
                        <p class="mt-1 font-mono text-lg font-bold text-stone-900" dir="ltr">{{ $submittedPropertyCode }}</p>
                    </div>
                @endif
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
        <form wire:submit="submit" class="space-y-6">
            {{-- Owner Section --}}
            <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-5">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">
                    {{ __('owners.public.submit.owner_section') }}
                </h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="ownerName" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.owner_name') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <input id="ownerName" type="text" wire:model="ownerName" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                        @error('ownerName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ownerType" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.owner_type') }}
                        </label>
                        <select id="ownerType" wire:model="ownerType" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                            @foreach ($ownerTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('ownerType') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ownerPhone" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.owner_phone') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <input id="ownerPhone" type="tel" dir="ltr" wire:model="ownerPhone" placeholder="01000000000" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-stone-900 text-end focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                        @error('ownerPhone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ownerSecondaryPhone" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.owner_secondary_phone') }} <span class="text-xs font-normal text-stone-500">({{ __('owners.public.common.optional') }})</span>
                        </label>
                        <input id="ownerSecondaryPhone" type="tel" dir="ltr" wire:model="ownerSecondaryPhone" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-stone-900 text-end focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                        @error('ownerSecondaryPhone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- Property Section --}}
            <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-5">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">
                    {{ __('owners.public.submit.property_section') }}
                </h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="titleAr" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.title_ar') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <input id="titleAr" type="text" wire:model="titleAr" placeholder="{{ __('owners.public.submit.title_placeholder') }}" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                        @error('titleAr') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="locationId" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.location') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <select id="locationId" wire:model="locationId" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                            <option value="">{{ __('owners.public.submit.location_placeholder') }}</option>
                            @foreach ($locations as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('locationId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.category') }}
                        </label>
                        <select id="category" wire:model="category" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="finishingStatus" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.finishing_status') }}
                        </label>
                        <select id="finishingStatus" wire:model="finishingStatus" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                            @foreach ($finishingStatuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('finishingStatus') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="areaSqm" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.area_sqm') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <input id="areaSqm" type="number" step="0.01" wire:model="areaSqm" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm text-stone-900 focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20">
                        @error('areaSqm') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="roomsCount" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.rooms_count') }}</label>
                            <input id="roomsCount" type="number" wire:model="roomsCount" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="bathroomsCount" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.bathrooms_count') }}</label>
                            <input id="bathroomsCount" type="number" wire:model="bathroomsCount" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="floorNumber" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.floor_number') }}</label>
                            <input id="floorNumber" type="number" wire:model="floorNumber" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="totalFloors" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.total_floors') }}</label>
                            <input id="totalFloors" type="number" wire:model="totalFloors" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="addressDetailsAr" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.address_details_ar') }}</label>
                        <input id="addressDetailsAr" type="text" wire:model="addressDetailsAr" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="descriptionAr" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.description_ar') }}</label>
                        <textarea id="descriptionAr" rows="3" wire:model="descriptionAr" class="mt-1.5 block w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm"></textarea>
                    </div>
                </div>
            </section>

            {{-- Offer Section --}}
            <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-5">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">
                    {{ __('owners.public.submit.offer_section') }}
                </h2>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="offerType" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.offer_type') }}</label>
                        <select id="offerType" wire:model.live="offerType" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm">
                            @foreach ($offerTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="askingPrice" class="block text-sm font-semibold text-stone-800">
                            {{ __('owners.public.submit.asking_price') }} <span class="text-rose-600">{{ __('owners.public.common.required_mark') }}</span>
                        </label>
                        <input id="askingPrice" type="number" step="0.01" wire:model="askingPrice" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
                        @error('askingPrice') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($offerType === 'rent')
                        <div>
                            <label for="rentPeriod" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.rent_period') }}</label>
                            <select id="rentPeriod" wire:model="rentPeriod" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm">
                                @foreach ($rentPeriods as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label for="cashPrice" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.cash_price') }}</label>
                            <input id="cashPrice" type="number" step="0.01" wire:model="cashPrice" class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-3.5 py-2 text-sm">
                        </div>

                        <div class="sm:col-span-2 flex flex-wrap gap-6 pt-1">
                            <label class="inline-flex min-h-[44px] items-center gap-2.5 text-sm font-medium text-stone-700">
                                <input type="checkbox" wire:model="acceptsCash" class="h-4 w-4 rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                                <span>{{ __('owners.public.submit.accepts_cash') }}</span>
                            </label>
                            <label class="inline-flex min-h-[44px] items-center gap-2.5 text-sm font-medium text-stone-700">
                                <input type="checkbox" wire:model="acceptsInstallments" class="h-4 w-4 rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                                <span>{{ __('owners.public.submit.accepts_installments') }}</span>
                            </label>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label class="inline-flex min-h-[44px] items-center gap-2.5 text-sm font-medium text-stone-700">
                            <input type="checkbox" wire:model="isNegotiable" class="h-4 w-4 rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                            <span>{{ __('owners.public.submit.is_negotiable') }}</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Photos Section --}}
            <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">
                    {{ __('owners.public.submit.photos_section') }}
                </h2>
                <div>
                    <label for="photos" class="block text-sm font-semibold text-stone-800">{{ __('owners.public.submit.photos_label') }}</label>
                    <input id="photos" type="file" multiple accept="image/jpeg,image/png,image/webp" wire:model="photos" class="mt-2 block w-full text-sm text-stone-700 file:me-4 file:min-h-[44px] file:rounded-xl file:border-0 file:bg-[#F2ECE0] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#142E26] hover:file:bg-[#E5DEC9]">
                    <p class="mt-1.5 text-xs text-stone-500">{{ __('owners.public.submit.photos_help') }}</p>
                    <p wire:loading wire:target="photos" class="mt-1.5 text-xs font-semibold text-[#142E26]">{{ __('public.common.loading') }}</p>
                    @error('photos') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    @error('photos.*') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- Consents Section --}}
            <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-stone-900 border-b border-stone-100 pb-3">
                    {{ __('owners.public.submit.consents_section') }}
                </h2>
                <div class="space-y-3">
                    <label class="flex items-start gap-3 text-sm text-stone-800">
                        <input type="checkbox" wire:model="ownerConsentGranted" class="mt-1 h-4 w-4 rounded border-stone-300 text-[#142E26] focus:ring-[#142E26]">
                        <span>{{ __('owners.public.submit.owner_consent') }}</span>
                    </label>
                    @error('ownerConsentGranted') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                    <label class="flex items-start gap-3 text-sm text-stone-700">
                        <input type="checkbox" wire:model="marketingConsentGranted" class="mt-1 h-4 w-4 rounded border-stone-300 text-[#142E26] focus:ring-[#142E26]">
                        <span>{{ __('owners.public.submit.marketing_consent') }}</span>
                    </label>
                </div>
            </section>

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex justify-end">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-[48px] items-center justify-center rounded-xl bg-[#142E26] px-8 py-3 text-base font-bold text-white shadow-sm hover:bg-[#0D201A] disabled:opacity-60 transition"
                >
                    {{ __('owners.public.submit.submit_button') }}
                </button>
            </div>
        </form>
    @endif
</div>
