@props(['title', 'showMenu' => true, 'showHeader' => true])

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | メグルメ</title>
    @vite('resources/css/app.css')
    @stack('styles')
</head>
<body class="min-h-dvh bg-stone-50 font-sans text-stone-900 antialiased">
    @auth
        @if ($showHeader)
            <x-header :user="auth()->user()" :show-menu="$showMenu" />
        @endif
    @endauth

    {{ $slot }}
    @stack('scripts')
</body>
</html>
