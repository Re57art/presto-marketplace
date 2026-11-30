<!doctype html>
<html lang="{{ config('app.locale') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title> {{ $title  ??  config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" sizes="32x32" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/js/app.js', 'resources/css/app.scss'])
</head>
<body class="min-vh-100 m-0 d-flex flex-column">
<x-navbar/>

<div class="flex-grow-1">
    {{  $slot  }}
</div>

<x-footer/>

<x-ui.alerts/>

@stack('scripts')
</body>
</html>