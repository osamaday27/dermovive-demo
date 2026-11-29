<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}" data-accent="{{ setting('ui_accent', 'blue') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ setting('company_name', 'Dermovive Pharma') }}</title>
    <link rel="icon" href="{{ asset('images/logo-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-page text-ink antialiased"
      x-data="{ collapsed: localStorage.getItem('sidebar') === '1', drawer: false,
                toggle() { this.collapsed = !this.collapsed; localStorage.setItem('sidebar', this.collapsed ? '1' : '0') } }">
<div class="flex min-h-screen">
    {{-- Sidebar (desktop) --}}
    <aside class="hidden md:flex flex-col bg-nav shrink-0 sticky top-0 h-screen transition-[width] duration-200"
           :class="collapsed ? 'w-16' : 'w-60'">
        <a href="{{ route('dashboard') }}" class="flex items-center justify-center h-16 px-3 border-b border-white/10">
            <img src="{{ asset('images/logo-white.png') }}" alt="{{ setting('company_name') }}" class="h-10 object-contain" x-show="!collapsed">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="h-9 object-contain" x-show="collapsed" x-cloak>
        </a>
        <nav class="flex-1 overflow-y-auto p-2">
            @include('partials.nav')
        </nav>
    </aside>

    {{-- Sidebar (mobile drawer) --}}
    <div class="md:hidden fixed inset-0 z-40" x-show="drawer" x-cloak>
        <div class="absolute inset-0 bg-black/40" @click="drawer = false"></div>
        <aside class="absolute top-0 bottom-0 start-0 w-64 bg-nav overflow-y-auto p-2">
            <div class="flex items-center justify-center h-14 mb-2">
                <img src="{{ asset('images/logo-white.png') }}" alt="" class="h-9">
            </div>
            @include('partials.nav', ['mobile' => true])
        </aside>
    </div>

    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-14 bg-nav text-white flex items-center gap-3 px-3 md:px-5 sticky top-0 z-30">
            <button type="button" class="p-1.5 rounded hover:bg-white/10 md:hidden" @click="drawer = true" aria-label="{{ __('Menu') }}">
                <x-icon name="menu" class="w-5 h-5"/>
            </button>
            <button type="button" class="p-1.5 rounded hover:bg-white/10 hidden md:block" @click="toggle()" aria-label="{{ __('Collapse menu') }}">
                <x-icon name="menu" class="w-5 h-5"/>
            </button>
            <h1 class="text-sm md:text-base font-semibold text-white truncate">{{ $title ?? '' }}</h1>

            <div class="flex-1 max-w-md ms-auto hidden sm:block">
                <livewire:global-search />
            </div>

            <div class="flex items-center gap-1 ms-auto sm:ms-0">
                <livewire:notifications lazy />

                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="px-2 py-1.5 rounded hover:bg-white/10 text-xs font-medium uppercase" @click="open = !open">
                        {{ app()->getLocale() }}
                    </button>
                    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-36 bg-white text-ink rounded-card border border-line shadow-sm py-1 z-50">
                        @foreach (config('dermovive.locales') as $code => $locale)
                            <a href="{{ route('locale', $code) }}" class="block px-3 py-1.5 text-sm hover:bg-page {{ app()->getLocale() === $code ? 'text-primary font-medium' : '' }}">{{ $locale['name'] }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="flex items-center gap-2 px-2 py-1.5 rounded hover:bg-white/10" @click="open = !open">
                        <span class="w-7 h-7 rounded-full bg-primary text-white grid place-items-center text-xs font-semibold">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="hidden lg:block text-sm">{{ auth()->user()->name }}</span>
                    </button>
                    <div x-show="open" x-cloak class="absolute end-0 mt-1 w-52 bg-white text-ink rounded-card border border-line shadow-sm py-1 z-50">
                        <div class="px-3 py-2 text-xs text-muted border-b border-line">{{ auth()->user()->role?->label }}</div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-start px-3 py-2 text-sm hover:bg-page">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 p-3 md:p-6">
            @if (session('success'))
                <div class="alert-success mb-4">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert-danger mb-4">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Toasts: $this->dispatch('notify', type: 'success', message: '...') --}}
<div class="fixed bottom-4 end-4 z-[60] flex flex-col gap-2 w-80"
     x-data="{ toasts: [] }"
     @notify.window="const t = { id: Date.now() + Math.random(), type: $event.detail.type || 'success', message: $event.detail.message };
                     toasts.push(t); setTimeout(() => toasts = toasts.filter(x => x.id !== t.id), 5000)">
    <template x-for="t in toasts" :key="t.id">
        <div class="shadow-sm" :class="{ 'alert-success': t.type === 'success', 'alert-danger': t.type === 'error', 'alert-warning': t.type === 'warning' }">
            <span x-text="t.message"></span>
        </div>
    </template>
</div>

@livewireScripts
</body>
</html>
