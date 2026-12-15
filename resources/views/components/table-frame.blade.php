@props(['label'])

<div class="m-4 overflow-x-auto rounded-lg border border-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ocean-500 focus-visible:ring-offset-2 sm:m-5" tabindex="0" role="region" aria-label="{{ $label }}">
    {{ $slot }}
</div>
