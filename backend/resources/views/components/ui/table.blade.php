@props(['minWidth' => null, 'label' => null])

<div class="min-w-0 overflow-x-auto rounded-md border border-stone-300 bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800"
    @if ($minWidth) role="region" aria-label="{{ $label }}" tabindex="0" @endif>
    <table @class(['w-full text-left text-sm [&_tbody_tr:hover]:bg-stone-50', $minWidth])>
        {{ $slot }}
    </table>
</div>
