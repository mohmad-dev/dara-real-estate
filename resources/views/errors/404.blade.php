<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('public.errors.not_found_title') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="arch-grid-travertine min-h-screen text-[#0E1111] antialiased flex items-center justify-center px-4 py-12">
    <main class="w-full max-w-xl rounded-3xl border border-[#E4DFD5] bg-white p-8 sm:p-12 text-center space-y-6">
        <div class="mx-auto inline-flex text-[#0D4A3E]">
            <x-public.brand-mark class="h-14 w-14" />
        </div>
        <div class="space-y-3">
            <p class="font-mono caption-3 text-[#8A622F]" dir="ltr">{{ __('public.errors.not_found_code') }}</p>
            <h1 class="heading-4 text-[#0E1111]">{{ __('public.errors.not_found_title') }}</h1>
            <p class="body-6 text-stone-600">{{ __('public.errors.not_found_body') }}</p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a
                href="{{ route('public.sale') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0D4A3E] px-5 py-2 button-md text-white transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#09362D] active:scale-[0.98]"
            >
                {{ __('public.errors.browse_properties') }}
            </a>
            <a
                href="{{ route('public.home') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#E4DFD5] bg-white px-5 py-2 button-sm text-[#0E1111] transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:bg-[#EFECE5] active:scale-[0.98]"
            >
                {{ __('public.errors.back_home') }}
            </a>
        </div>
    </main>
</body>
</html>
