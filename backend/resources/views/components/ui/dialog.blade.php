@props(['id', 'width' => 'max-w-md'])

<dialog id="{{ $id }}" {{ $attributes->class([
    'm-auto max-h-[90dvh] w-[calc(100%_-_2rem)] overflow-y-auto rounded-md border border-stone-300 bg-white p-5 text-stone-900 backdrop:bg-stone-900/40 sm:p-6',
    $width,
]) }}>
    {{ $slot }}
</dialog>
