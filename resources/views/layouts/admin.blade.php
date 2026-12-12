<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · Admin · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $extraAssets ?? []))
</head>
<body class="bg-[#eef3f7]">
    <header class="site-header !static">
        <div class="bar">
            <a href="{{ route('admin.dashboard') }}" class="brand"><x-penguin /><span class="brand-text"><small>Aprende con</small><span>Pingui <b>Dev</b></span></span> <span class="ml-1 rounded-md bg-ink px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-snow">admin</span></a>
            <form method="POST" action="{{ route('admin.logout') }}" class="ml-auto">
                @csrf
                <button class="btn btn-ghost !min-h-9 !py-1.5" type="submit">Salir</button>
            </form>
        </div>
        <nav class="no-scrollbar mx-auto flex max-w-6xl gap-1 overflow-x-auto px-4 pb-2 sm:px-6" aria-label="Administración">
            @foreach ([['admin.dashboard', 'Resumen', 'admin.dashboard'], ['admin.posts.index', 'Publicaciones', 'admin.posts.*'], ['admin.topics.index', 'Temas y subtemas', 'admin.topics.*'], ['home', 'Ver sitio ↗', 'home']] as [$r, $label, $pattern])
                <a href="{{ route($r) }}" class="shrink-0 rounded-full px-3.5 py-2 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-ink text-snow' : 'text-ink-2 hover:bg-ice' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </header>
    <main class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6">
        @if (session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('topic'))
            <div class="flash-error" role="alert">{{ $errors->first('topic') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
