@props(['tone' => 'neutral'])

@php
    $tones = [
        'success' => 'border-green-300 bg-green-50 text-green-900',
        'warning' => 'border-amber-300 bg-amber-50 text-amber-950',
        'danger' => 'border-red-300 bg-red-50 text-red-900',
        'neutral' => 'border-stone-300 bg-stone-100 text-stone-700',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold', $tones[$tone]]) }}>
    {{ $slot }}
</span>
