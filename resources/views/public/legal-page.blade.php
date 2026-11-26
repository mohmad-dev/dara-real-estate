@component('layouts.app', [
    'title' => $title,
    'metaDescription' => $metaDescription,
    'canonicalUrl' => $canonicalUrl,
])
    <div class="mx-auto max-w-3xl space-y-8">
        <section class="rounded-3xl border border-[#E4DFD5] bg-white p-6 sm:p-8 space-y-3">
            <a
                href="{{ route('public.home') }}"
                class="inline-flex min-h-11 items-center gap-2 button-sm text-[#0D4A3E] hover:underline rounded-lg"
            >
                <x-public.icon name="arrow-left" class="h-4 w-4 rotate-180" />
                <span>{{ __('public.errors.back_home') }}</span>
            </a>
            <h1 class="heading-3 text-[#0E1111]">{{ $heading }}</h1>
            <p class="body-3 text-stone-600">{{ $intro }}</p>
        </section>

        <section class="grid gap-4">
            @foreach ($sections as $section)
                <article class="rounded-2xl border border-[#E4DFD5] bg-white p-6 space-y-2">
                    <h2 class="heading-6 text-[#0E1111]">{{ $section['title'] }}</h2>
                    <p class="body-6 leading-relaxed text-stone-600">{{ $section['body'] }}</p>
                </article>
            @endforeach
        </section>
    </div>
@endcomponent
