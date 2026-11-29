@props(['icon' => 'document', 'title', 'description' => null, 'href' => null, 'click' => null, 'action' => null])
{{-- Pass `href` for a link, or `click` (a Livewire action, e.g. "openEntry") to trigger a modal/method instead. --}}

<div {{ $attributes->merge(['class' => 'flex flex-col h-full text-center p-7 rounded-2xl border border-line bg-surface transition-all duration-200 hover:-translate-y-1 hover:shadow-md hover:border-primary/40']) }}>
    <span class="w-14 h-14 mx-auto mb-5 rounded-2xl bg-primary-soft text-primary flex items-center justify-center shrink-0">
        <x-icon :name="$icon" class="w-7 h-7"/>
    </span>
    <h3 class="text-base font-bold text-ink mb-2.5">{{ $title }}</h3>
    @if ($description)
        <p class="text-sm text-muted leading-relaxed mb-6 line-clamp-2 min-h-[2lh]">{{ $description }}</p>
    @endif
    @if ($click)
        <button type="button" wire:click="{{ $click }}" class="btn btn-primary mt-auto w-full h-auto py-2.5 px-5 rounded-xl font-medium text-sm justify-center">{{ $action ?? __('Open') }}</button>
    @else
        <a href="{{ $href }}" class="btn btn-primary mt-auto w-full h-auto py-2.5 px-5 rounded-xl font-medium text-sm justify-center">{{ $action ?? __('Open') }}</a>
    @endif
</div>
