@props(['show', 'title' => '', 'width' => 'max-w-2xl'])
{{-- Usage: <x-modal show="showForm" :title="__('New customer')"> ... <x-slot:footer>...</x-slot:footer></x-modal> --}}
<div x-data="{ open: $wire.entangle('{{ $show }}') }" x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-start justify-center p-4 overflow-y-auto" @keydown.escape.window="open = false">
    <div class="fixed inset-0 bg-slate-900/40" @click="open = false"></div>
    <div class="relative w-full {{ $width }} bg-surface rounded-card border border-line mt-10 mb-10">
        <div class="card-header">
            <h3 class="card-title">{{ $title }}</h3>
            <button type="button" class="btn-ghost p-1 rounded" @click="open = false" aria-label="{{ __('Close') }}"><x-icon name="x" class="w-4 h-4"/></button>
        </div>
        <div class="p-4">{{ $slot }}</div>
        @isset($footer)
            <div class="flex justify-end gap-2 px-4 py-3 border-t border-line bg-page rounded-b-card">{{ $footer }}</div>
        @endisset
    </div>
</div>
