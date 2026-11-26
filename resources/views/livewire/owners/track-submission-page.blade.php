<div class="space-y-8">
    <section class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8 shadow-sm">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900">
            {{ __('owners.public.track.title') }}
        </h1>
        <p class="mt-2 max-w-2xl text-sm sm:text-base leading-relaxed text-stone-600">
            {{ __('owners.public.track.subtitle') }}
        </p>

        <form wire:submit="lookup" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="trackingCode" class="block text-sm font-semibold text-stone-800">
                    {{ __('owners.public.track.code_label') }}
                </label>
                <input
                    id="trackingCode"
                    type="text"
                    dir="ltr"
                    wire:model="trackingCode"
                    placeholder="{{ __('owners.public.track.code_placeholder') }}"
                    class="mt-1.5 block w-full min-h-[44px] rounded-xl border border-stone-300 px-4 py-2 font-mono text-sm uppercase text-end focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-700/20"
                >
                @error('trackingCode') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <button
                type="submit"
                class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-amber-800 px-6 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-900 transition"
            >
                {{ __('owners.public.track.search_button') }}
            </button>
        </form>
    </section>

    @if ($hasSearched && $result === null)
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm font-semibold text-amber-900">
            {{ __('owners.public.track.not_found') }}
        </section>
    @elseif ($result !== null)
        <section class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                <h2 class="text-lg font-bold text-stone-900">{{ __('owners.public.track.result_title') }}</h2>
                <span class="inline-flex items-center rounded-full px-3.5 py-1 text-xs font-bold {{ match ($result['status']) {
                    'approved' => 'bg-emerald-100 text-emerald-800',
                    'rejected' => 'bg-rose-100 text-rose-800',
                    default => 'bg-amber-100 text-amber-800',
                } }}">
                    {{ $result['status_label'] }}
                </span>
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl bg-stone-50 p-4">
                    <dt class="text-xs font-semibold text-stone-500">{{ __('owners.public.track.code_label') }}</dt>
                    <dd class="mt-1 font-mono text-sm font-bold text-stone-900" dir="ltr">{{ $result['tracking_code'] }}</dd>
                </div>
                <div class="rounded-xl bg-stone-50 p-4">
                    <dt class="text-xs font-semibold text-stone-500">{{ __('owners.public.track.type_label') }}</dt>
                    <dd class="mt-1 text-sm font-bold text-stone-900">{{ $result['request_type_label'] }}</dd>
                </div>
                @if ($result['property_code'] !== null)
                    <div class="rounded-xl bg-stone-50 p-4">
                        <dt class="text-xs font-semibold text-stone-500">{{ __('owners.public.track.property_code_label') }}</dt>
                        <dd class="mt-1 font-mono text-sm font-bold text-stone-900" dir="ltr">{{ $result['property_code'] }}</dd>
                    </div>
                @endif
                <div class="rounded-xl bg-stone-50 p-4">
                    <dt class="text-xs font-semibold text-stone-500">{{ __('owners.public.track.submitted_at') }}</dt>
                    <dd class="mt-1 font-mono text-sm text-stone-800" dir="ltr">{{ $result['submitted_at'] }}</dd>
                </div>
            </dl>

            @if ($result['status'] === 'pending')
                <p class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-900">
                    {{ __('owners.public.track.pending_hint') }}
                </p>
            @elseif (filled($result['review_notes']))
                <div class="rounded-xl border border-stone-200 bg-stone-50 p-4 space-y-1">
                    <p class="text-xs font-semibold text-stone-500">{{ __('owners.public.track.review_notes') }}</p>
                    <p class="text-sm text-stone-800">{{ $result['review_notes'] }}</p>
                </div>
            @endif
        </section>
    @endif
</div>
