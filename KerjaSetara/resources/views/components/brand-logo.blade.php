@props([
    'href',
    'ariaLabel' => 'KerjaSetara',
    'iconWrapperClass' => 'w-8 h-8 bg-blue-900 rounded-lg flex items-center justify-center shadow-sm',
    'iconClass' => 'w-5 h-5 text-white',
    'wordmarkClass' => 'text-lg font-bold text-blue-900 tracking-tight',
    'contentClass' => 'flex flex-col',
    'tagline' => null,
    'taglineClass' => '',
])

<a href="{{ $href }}"
   aria-label="{{ $ariaLabel }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 group']) }}>
    <span class="{{ $iconWrapperClass }}">
        <svg class="{{ $iconClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
        </svg>
    </span>
    <span class="{{ $contentClass }}">
        <span class="{{ $wordmarkClass }}">KerjaSetara</span>
        @if ($tagline)
            <span class="{{ $taglineClass }}">{{ $tagline }}</span>
        @endif
        {{ $slot }}
    </span>
</a>
