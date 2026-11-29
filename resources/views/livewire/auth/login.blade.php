<div class="w-full max-w-sm">
    <div class="card p-6">
        <div class="flex justify-center mb-6">
            <img src="{{ company_logo_url() }}" alt="{{ setting('company_name') }}" class="h-20 object-contain">
        </div>
        <h2 class="text-lg font-semibold text-center mb-1">{{ __('Sign in') }}</h2>
        <p class="text-sm text-muted text-center mb-6">{{ __('Business management system') }}</p>

        @if (session('error'))
            <div class="alert-danger mb-4">{{ session('error') }}</div>
        @endif

        <form wire:submit="login" class="space-y-4">
            <x-field :label="__('Username or email')" for="username" error="username">
                <input id="username" type="text" wire:model="username" class="input" autocomplete="username" autofocus>
            </x-field>
            <x-field :label="__('Password')" for="password" error="password">
                <input id="password" type="password" wire:model="password" class="input" autocomplete="current-password">
            </x-field>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" wire:model="remember" class="rounded border-line"> {{ __('Remember me') }}
            </label>
            <button type="submit" class="btn btn-primary w-full" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">{{ __('Sign in') }}</span>
                <span wire:loading wire:target="login">{{ __('Signing in...') }}</span>
            </button>
        </form>
    </div>
    <div class="flex justify-center gap-3 mt-4 text-xs">
        @foreach (config('dermovive.locales') as $code => $locale)
            <a href="{{ route('locale', $code) }}" class="{{ app()->getLocale() === $code ? 'text-primary font-medium' : 'text-muted' }}">{{ $locale['name'] }}</a>
        @endforeach
    </div>
</div>
