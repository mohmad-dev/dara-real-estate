<div class="mx-auto max-w-2xl space-y-8">
    <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-3">
        <h1 class="heading-3 text-[#0E1111]">{{ __('public.contact.heading') }}</h1>
        <p class="body-3 text-stone-600">{{ __('public.contact.subtitle') }}</p>
    </section>

    @if ($submitted)
        <section class="rounded-3xl border border-emerald-200 bg-emerald-50 p-6 sm:p-8 space-y-2">
            <h2 class="heading-6 text-emerald-950">{{ __('public.contact.success_title') }}</h2>
            <p class="body-6 text-emerald-900">{{ __('public.contact.success_body') }}</p>
        </section>
    @else
        <form wire:submit="submit" class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-6">
            <div>
                <label for="c-name" class="block body-4 text-[#0E1111]">{{ __('public.contact.customer_name') }}</label>
                <input
                    id="c-name"
                    type="text"
                    required
                    minlength="3"
                    wire:model="customerName"
                    class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                >
                @error('customerName') <p class="mt-1 caption-4 text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="c-phone" class="block body-4 text-[#0E1111]">{{ __('public.contact.customer_phone') }}</label>
                    <input
                        id="c-phone"
                        type="tel"
                        dir="ltr"
                        required
                        minlength="8"
                        wire:model="customerPhone"
                        placeholder="01000000000"
                        class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-end text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"
                    >
                    @error('customerPhone') <p class="mt-1 caption-4 text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="c-channel" class="block body-4 text-[#0E1111]">{{ __('public.contact.preferred_channel') }}</label>
                    <select id="c-channel" wire:model="preferredContactChannel" class="mt-1.5 block w-full min-h-11 rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20">
                        @foreach ($contactChannels as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="c-msg" class="block body-4 text-[#0E1111]">{{ __('public.contact.message') }}</label>
                <textarea id="c-msg" rows="3" wire:model="message" class="mt-1.5 block w-full rounded-xl border border-[#E4DFD5] bg-[#F7F5F0] px-3.5 py-2.5 body-6 text-[#0E1111] focus:border-[#0D4A3E] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0D4A3E]/20"></textarea>
            </div>

            <div class="space-y-3 body-6 text-stone-700">
                <label class="flex items-start gap-2.5">
                    <input type="checkbox" required wire:model="contactConsentGranted" class="mt-1 h-4 w-4 rounded border-stone-300 text-[#0D4A3E] focus:ring-[#0D4A3E]">
                    <span>{{ __('public.contact.contact_consent') }}</span>
                </label>
                @error('contactConsentGranted') <p class="caption-4 text-rose-700">{{ $message }}</p> @enderror

                <label class="flex items-start gap-2.5">
                    <input type="checkbox" wire:model="marketingConsentGranted" class="mt-1 h-4 w-4 rounded border-stone-300 text-[#0D4A3E] focus:ring-[#0D4A3E]">
                    <span>{{ __('public.contact.marketing_consent') }}</span>
                </label>
            </div>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="inline-flex w-full min-h-12 items-center justify-center rounded-xl bg-[#0D4A3E] px-6 py-3 button-md text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98] disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0D4A3E] focus-visible:ring-offset-2"
            >
                {{ __('public.contact.submit_button') }}
            </button>
        </form>
    @endif
</div>
