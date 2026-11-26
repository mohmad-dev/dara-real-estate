<div class="space-y-8">
    <section class="rounded-3xl border border-[#E4DFD5] bg-[#0E1111] px-6 py-8 text-white sm:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="space-y-2">
                <p class="caption-3 uppercase tracking-wider text-[#A67C46]">{{ __('owners.public.common.platform_tagline') }}</p>
                <h1 class="display-3 font-semibold text-white">{{ __('owners.portal.title') }}</h1>
                <p class="body-2 max-w-2xl text-stone-300">{{ __('owners.portal.subtitle') }}</p>
            </div>
            @if ($dashboard !== null)
                <div class="flex flex-wrap items-center gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/5 px-4 py-2.5 text-sm">
                        <p class="font-semibold text-white">{{ __('owners.portal.welcome', ['name' => $dashboard->ownerName]) }}</p>
                        <p class="font-mono text-xs text-stone-300" dir="ltr">{{ $dashboard->maskedPhone }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="logout"
                        class="inline-flex min-h-11 items-center rounded-xl border border-white/25 bg-white/10 px-4 py-2 button-sm text-white transition hover:bg-white/20"
                    >
                        {{ __('owners.portal.logout_button') }}
                    </button>
                </div>
            @endif
        </div>
    </section>

    @if ($dashboard === null)
        <section class="mx-auto max-w-xl rounded-3xl border border-[#E4DFD5] bg-white p-6 shadow-sm sm:p-8">
            <div class="space-y-2 border-b border-[#E4DFD5] pb-5">
                <h2 class="title-2 font-semibold text-[#0E1111]">{{ __('owners.portal.login_title') }}</h2>
                <p class="caption-2 text-stone-600">{{ __('owners.portal.login_subtitle') }}</p>
            </div>

            <form wire:submit="login" class="mt-6 space-y-5">
                <div>
                    <label for="ownerPhone" class="mb-2 block caption-2 font-medium text-[#0E1111]">
                        {{ __('owners.portal.owner_phone') }}
                    </label>
                    <input
                        id="ownerPhone"
                        type="text"
                        wire:model="ownerPhone"
                        dir="ltr"
                        placeholder="01012345678"
                        class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-4 py-2.5 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                    >
                    @error('ownerPhone')
                        <p class="mt-1.5 caption-3 text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="referenceCode" class="mb-2 block caption-2 font-medium text-[#0E1111]">
                        {{ __('owners.portal.reference_code') }}
                    </label>
                    <input
                        id="referenceCode"
                        type="text"
                        wire:model="referenceCode"
                        dir="ltr"
                        placeholder="{{ __('owners.portal.reference_placeholder') }}"
                        class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-4 py-2.5 font-mono text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                    >
                    @error('referenceCode')
                        <p class="mt-1.5 caption-3 text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#0D4A3E] px-5 py-3 button-sm text-white transition hover:bg-[#09362D]"
                >
                    {{ __('owners.portal.login_button') }}
                </button>
            </form>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#E4DFD5] pt-5 caption-2 text-stone-600">
                <a href="{{ route('owners.submit') }}" class="font-medium text-[#0D4A3E] hover:underline">
                    {{ __('owners.portal.links.submit_new') }}
                </a>
                <a href="{{ route('owners.track') }}" class="font-medium text-[#0D4A3E] hover:underline">
                    {{ __('owners.portal.links.track_code') }}
                </a>
            </div>
        </section>
    @else
        <div class="rounded-2xl border border-[#0D4A3E]/20 bg-[#0D4A3E]/5 px-4 py-3 caption-2 text-[#0D4A3E]">
            {{ __('owners.portal.privacy_notice') }}
        </div>

        {{-- KPI Summary Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-[#E4DFD5] bg-white p-5">
                <p class="caption-3 text-stone-500">{{ __('owners.portal.stats.properties') }}</p>
                <p class="mt-2 font-mono text-2xl font-semibold text-[#0E1111]">{{ $dashboard->totalProperties }}</p>
            </div>
            <div class="rounded-2xl border border-[#E4DFD5] bg-white p-5">
                <p class="caption-3 text-stone-500">{{ __('owners.portal.stats.published') }}</p>
                <p class="mt-2 font-mono text-2xl font-semibold text-[#0D4A3E]">{{ $dashboard->publishedListingsCount }}</p>
            </div>
            <div class="rounded-2xl border border-[#E4DFD5] bg-white p-5">
                <p class="caption-3 text-stone-500">{{ __('owners.portal.stats.viewings') }}</p>
                <p class="mt-2 font-mono text-2xl font-semibold text-[#0E1111]">{{ $dashboard->totalViewingsCount }}</p>
            </div>
            <div class="rounded-2xl border border-[#E4DFD5] bg-white p-5">
                <p class="caption-3 text-stone-500">{{ __('owners.portal.stats.inquiries') }}</p>
                <p class="mt-2 font-mono text-2xl font-semibold text-[#0E1111]">{{ $dashboard->totalInquiriesCount }}</p>
            </div>
            <div class="rounded-2xl border border-[#E4DFD5] bg-white p-5">
                <p class="caption-3 text-stone-500">{{ __('owners.portal.stats.pending_requests') }}</p>
                <p class="mt-2 font-mono text-2xl font-semibold text-[#A67C46]">{{ $dashboard->pendingRequestsCount }}</p>
            </div>
        </section>

        <div class="grid gap-8 lg:grid-cols-12">
            {{-- Owned Properties --}}
            <section class="space-y-4 lg:col-span-7">
                <h2 class="title-2 font-semibold text-[#0E1111]">{{ __('owners.portal.sections.properties') }}</h2>

                @forelse ($dashboard->properties as $property)
                    <article class="rounded-2xl border border-[#E4DFD5] bg-white p-5 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-mono text-xs font-semibold text-[#A67C46]">{{ $property->code }}</p>
                                <h3 class="title-3 font-semibold text-[#0E1111]">{{ $property->titleAr }}</h3>
                                <p class="caption-2 text-stone-500">{{ $property->locationNameAr }} • {{ $property->categoryLabel }} • {{ $property->areaSqm }} {{ __('owners.public.common.sqm') }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <span class="rounded-full bg-[#F7F5F0] px-3 py-1 caption-3 font-medium text-[#0E1111]">
                                    {{ __('owners.portal.fields.review_status') }}: {{ $property->reviewStatusLabel }}
                                </span>
                                <span class="rounded-full bg-[#0D4A3E]/10 px-3 py-1 caption-3 font-medium text-[#0D4A3E]">
                                    {{ __('owners.portal.fields.availability') }}: {{ $property->availabilityStatusLabel }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 rounded-xl bg-[#F7F5F0] p-3">
                            <div>
                                <p class="caption-3 text-stone-500">{{ __('owners.portal.fields.viewings_count') }}</p>
                                <p class="font-mono text-lg font-semibold text-[#0E1111]">{{ $property->viewingsCount }}</p>
                            </div>
                            <div>
                                <p class="caption-3 text-stone-500">{{ __('owners.portal.fields.inquiries_count') }}</p>
                                <p class="font-mono text-lg font-semibold text-[#0E1111]">{{ $property->inquiriesCount }}</p>
                            </div>
                        </div>

                        @if ($property->listings !== [])
                            <div class="space-y-2 border-t border-[#E4DFD5] pt-3">
                                @foreach ($property->listings as $listing)
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                        <span class="font-medium text-[#0E1111]">
                                            {{ $listing['offer_type_label'] }} — {{ number_format((float) $listing['asking_price'], 0) }} {{ __('owners.public.common.egp') }}
                                            @if ($listing['rent_period'])
                                                ({{ $listing['rent_period'] }})
                                            @endif
                                        </span>
                                        <span class="rounded-lg border border-[#E4DFD5] px-2.5 py-0.5 caption-3 text-stone-700">
                                            {{ $listing['status_label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#E4DFD5] bg-white p-6 text-center caption-2 text-stone-500">
                        {{ __('owners.portal.empty_properties') }}
                    </div>
                @endforelse
            </section>

            {{-- Quick Direct Change Request --}}
            <section class="space-y-6 lg:col-span-5">
                <div class="rounded-2xl border border-[#E4DFD5] bg-white p-6">
                    <h2 class="title-3 font-semibold text-[#0E1111]">{{ __('owners.portal.sections.quick_request') }}</h2>

                    @if ($statusMessage)
                        <div class="mt-4 rounded-xl border border-[#0D4A3E]/30 bg-[#0D4A3E]/10 px-4 py-3 caption-2 font-medium text-[#0D4A3E]">
                            {{ $statusMessage }}
                        </div>
                    @endif

                    <form wire:submit="submitChangeRequest" class="mt-5 space-y-4">
                        <div>
                            <label for="selectedPropertyCode" class="mb-1.5 block caption-2 font-medium text-[#0E1111]">
                                {{ __('owners.portal.fields.property') }}
                            </label>
                            <select
                                id="selectedPropertyCode"
                                wire:model="selectedPropertyCode"
                                class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                            >
                                @foreach ($dashboard->properties as $property)
                                    <option value="{{ $property->code }}">{{ $property->code }} — {{ $property->titleAr }}</option>
                                @endforeach
                            </select>
                            @error('selectedPropertyCode')
                                <p class="mt-1 caption-3 text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="requestType" class="mb-1.5 block caption-2 font-medium text-[#0E1111]">
                                {{ __('owners.portal.fields.request_type') }}
                            </label>
                            <select
                                id="requestType"
                                wire:model.live="requestType"
                                class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                            >
                                @foreach ($requestTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="offerType" class="mb-1.5 block caption-2 font-medium text-[#0E1111]">
                                {{ __('owners.portal.fields.offer_type') }}
                            </label>
                            <select
                                id="offerType"
                                wire:model="offerType"
                                class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                            >
                                <option value="">{{ __('owners.public.request.offer_type_auto') }}</option>
                                @foreach ($offerTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($requestType === 'price_change')
                            <div>
                                <label for="newAskingPrice" class="mb-1.5 block caption-2 font-medium text-[#0E1111]">
                                    {{ __('owners.portal.fields.new_asking_price') }}
                                </label>
                                <input
                                    id="newAskingPrice"
                                    type="number"
                                    step="0.01"
                                    wire:model="newAskingPrice"
                                    dir="ltr"
                                    class="w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                                >
                                @error('newAskingPrice')
                                    <p class="mt-1 caption-3 text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif

                        <div>
                            <label for="requestNotes" class="mb-1.5 block caption-2 font-medium text-[#0E1111]">
                                {{ __('owners.portal.fields.notes') }}
                            </label>
                            <textarea
                                id="requestNotes"
                                rows="3"
                                wire:model="requestNotes"
                                class="w-full rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3 py-2 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none"
                            ></textarea>
                        </div>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[#0D4A3E] px-5 py-2.5 button-sm text-white transition hover:bg-[#09362D]"
                        >
                            {{ __('owners.portal.submit_request') }}
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-[#E4DFD5] bg-white p-6 space-y-4">
                    <h2 class="title-3 font-semibold text-[#0E1111]">{{ __('owners.portal.sections.requests_history') }}</h2>
                    @forelse ($dashboard->requests as $req)
                        <div class="rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] p-3.5 space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold text-[#0D4A3E]">{{ $req['tracking_code'] }}</span>
                                <span class="rounded-full bg-white px-2.5 py-0.5 caption-3 text-[#0E1111]">{{ $req['status_label'] }}</span>
                            </div>
                            <p class="caption-2 font-medium text-[#0E1111]">{{ $req['request_type_label'] }} @if ($req['property_code']) • {{ $req['property_code'] }} @endif</p>
                            @if ($req['review_notes'])
                                <p class="caption-3 text-stone-600">{{ $req['review_notes'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="caption-2 text-stone-500">{{ __('owners.portal.empty_requests') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
