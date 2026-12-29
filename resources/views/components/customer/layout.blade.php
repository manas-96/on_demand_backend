@props([
    'title' => null,
    'active' => 'none',
    'customer' => null,
    'header' => true,
    'footer' => false,
    'bodyClass' => 'bg-canvas',
])
{{--
    Customer portal page shell.
    $customer: null for guests, or ['name', 'first_name', 'initials', 'email', 'unread_notifications'].
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'Grab A Hand') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/customer.css', 'resources/js/customer.js'])
    {{ $head ?? '' }}
</head>
<body class="min-h-screen {{ $bodyClass }} font-sans text-ink">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:font-semibold">Skip to content</a>

    @if ($header)
        <x-customer.header :active="$active" :customer="$customer" />
    @endif

    {{-- Pages without the site header (sign-in screens) show the status inside their own card. --}}
    @if ($header && session('status'))
        <div class="wrap pt-6">
            <div role="status" class="flex items-center gap-3 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
                <x-customer.icon name="check" :size="18" class="[stroke-width:2.6]" />
                {{ session('status') }}
            </div>
        </div>
    @endif

    <div id="main">
        {{ $slot }}
    </div>

    @if ($footer)
        <x-customer.footer />
    @endif

    {{ $scripts ?? '' }}
    <x-clear-errors-on-input />
</body>
</html>
