<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <div class="relative">
        <x-icon name="search" class="w-4 h-4 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400"/>
        <input type="search" wire:model.live.debounce.300ms="q" @focus="open = true" @input="open = true"
               class="w-full h-9 ps-9 pe-3 text-sm rounded-control bg-white/10 border border-white/10 text-white placeholder:text-slate-400 focus:outline-none focus:bg-white focus:text-ink"
               placeholder="{{ __('Search customers, products, invoices...') }}">
    </div>
    @if (mb_strlen(trim($q)) >= 2)
        <div x-show="open" x-cloak class="absolute mt-1 w-full bg-white text-ink rounded-card border border-line shadow-sm z-50 max-h-96 overflow-y-auto">
            @forelse ($results as $r)
                <a href="{{ $r['url'] }}" class="flex justify-between gap-2 px-3 py-2 text-sm hover:bg-page border-b border-line last:border-0">
                    <span class="truncate">{{ $r['label'] }} <span class="text-muted num">{{ $r['sub'] }}</span></span>
                    <span class="text-xs text-muted shrink-0">{{ $r['group'] }}</span>
                </a>
            @empty
                <div class="px-3 py-3 text-sm text-muted">{{ __('No records found.') }}</div>
            @endforelse
        </div>
    @endif
</div>
