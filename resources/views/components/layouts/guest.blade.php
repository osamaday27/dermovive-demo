<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}" data-accent="{{ setting('ui_accent', 'blue') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Sign in') }} · {{ setting('company_name', 'Dermovive Pharma') }}</title>
    <link rel="icon" href="{{ asset('images/logo-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-page text-ink antialiased min-h-screen grid place-items-center p-4">
    {{ $slot }}
    @livewireScripts
</body>
</html>
