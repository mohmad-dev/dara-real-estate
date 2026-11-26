@props(['class' => 'h-9 w-9'])

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 40 40"
    fill="none"
    aria-hidden="true"
    {{ $attributes->merge(['class' => $class]) }}
>
    <rect width="40" height="40" rx="10" fill="currentColor" fill-opacity="0.12" />
    <path
        d="M9 30V14.5L17 9.5V30"
        stroke="currentColor"
        stroke-width="2.2"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <path
        d="M20 30V7L31 13V30"
        stroke="currentColor"
        stroke-width="2.2"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <path
        d="M6.5 30H33.5"
        stroke="#A67C46"
        stroke-width="2.2"
        stroke-linecap="round"
    />
    <path
        d="M24.5 16.5H27M24.5 21H27"
        stroke="#A67C46"
        stroke-width="2"
        stroke-linecap="round"
    />
</svg>
