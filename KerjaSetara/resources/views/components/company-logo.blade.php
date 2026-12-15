@props([
    'company' => null,
    'size' => 'md',
])

@php
    $sizeClasses = [
        'sm' => 'w-9 h-9',
        'md' => 'w-12 h-12',
        'lg' => 'w-16 h-16',
        'xl' => 'w-20 h-20',
    ];
    $sizeClass = $sizeClasses[$size] ?? $sizeClasses['md'];
    $companyName = $company?->company_name ?? 'Perusahaan';
    $logoUrl = $company?->logo_url;
    $logoInitials = $company?->logo_initials ?? 'CO';
@endphp

<div
    x-data="{ logoFailed: false }"
    {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center overflow-hidden '.$sizeClass]) }}
>
    @if ($logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="Logo {{ $companyName }}"
            loading="lazy"
            class="h-full w-full bg-white object-contain p-1.5"
            x-show="!logoFailed"
            x-on:error="logoFailed = true"
        >
        <span
            class="flex h-full w-full items-center justify-center bg-gradient-to-tr from-blue-900 to-indigo-700 text-sm font-extrabold text-white"
            x-cloak
            x-show="logoFailed"
        >
            {{ $logoInitials }}
        </span>
    @else
        <span class="flex h-full w-full items-center justify-center bg-gradient-to-tr from-blue-900 to-indigo-700 text-sm font-extrabold text-white">
            {{ $logoInitials }}
        </span>
    @endif
</div>
