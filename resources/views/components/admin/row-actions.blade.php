@props(['label' => 'Row actions'])
{{-- "More" menu for table rows. The menu is position:fixed so the table's horizontal scroll never clips it. --}}
<div class="inline-block text-start"
     x-data="rowActions"
     @keydown.escape.window="open = false" @scroll.window="open = false" @resize.window="open = false">
    <button type="button" class="touch-target rounded-md text-gray-500 hover:bg-sand hover:text-ink" @click="toggle($event)" :aria-expanded="open" aria-haspopup="menu" aria-label="{{ $label }}">
        <x-icon name="dots" class="w-4 h-4" />
    </button>
    <div x-ref="menu" x-show="open" x-cloak @click.outside="open = false" role="menu" :style="'top:' + top + 'px;left:' + left + 'px'"
         class="fixed z-50 w-48 rounded-md border border-ink/10 bg-white py-1 text-sm shadow-md">
        {{ $slot }}
    </div>
</div>
