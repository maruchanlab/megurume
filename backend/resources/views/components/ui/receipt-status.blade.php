@props(['status'])

@php
    [$label, $colors] = match ($status) {
        \App\Models\Receipt::STATUS_APPROVED => ['承認', 'border-green-200 bg-green-50 text-green-900'],
        \App\Models\Receipt::STATUS_REJECTED => ['却下', 'border-red-200 bg-red-50 text-red-900'],
        \App\Models\Receipt::STATUS_PENDING => ['未承認', 'border-amber-200 bg-amber-50 text-amber-950'],
        default => [$status, 'border-stone-200 bg-stone-50 text-stone-800'],
    };
@endphp

<span {{ $attributes->class(['inline-flex rounded-md border px-2 py-0.5 text-sm font-semibold', $colors]) }}>{{ $label }}</span>
