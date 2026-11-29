<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button type="button" class="relative p-1.5 rounded hover:bg-white/10" @click="open = !open" aria-label="{{ __('Notifications') }}">
        <x-icon name="bell" class="w-5 h-5"/>
        @if (count($items))
            <span class="absolute -top-0.5 -end-0.5 min-w-4 h-4 px-1 rounded-full bg-brand-rose text-white text-[10px] grid place-items-center num">{{ count($items) }}</span>
        @endif
    </button>
    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-80 bg-white text-ink rounded-card border border-line shadow-sm z-50">
        <div class="px-3 py-2 text-xs font-medium text-muted border-b border-line">{{ __('Notifications') }}</div>
        @forelse ($items as $item)
            <a href="{{ $item['url'] }}" class="flex items-start gap-2 px-3 py-2 text-sm hover:bg-page border-b border-line last:border-0">
                <span class="mt-1.5 w-2 h-2 rounded-full shrink-0 {{ $item['type'] === 'danger' ? 'bg-danger-text' : 'bg-warning-text' }}"></span>
                <span>{{ $item['label'] }}</span>
            </a>
        @empty
            <div class="px-3 py-4 text-sm text-muted">{{ __('Everything is in order.') }}</div>
        @endforelse
    </div>
</div>
