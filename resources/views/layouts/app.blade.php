<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f4f8fb">
    <meta name="description" content="@yield('description', 'Aprende con Pingui Dev: programación paso a paso, con temas y subtemas organizados.')">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 btn btn-primary">Saltar al contenido</a>
    <header class="site-header">
        <div class="bar">
            <a href="{{ route('home') }}" class="brand"><x-penguin /><span class="brand-text"><small>Aprende con</small><span>Pingui <b>Dev</b></span></span></a>
            <nav class="nav-links" aria-label="Principal">
                <a href="{{ route('home') }}#temas">Temas</a>
                <a href="{{ route('search') }}" @if(request()->routeIs('search')) aria-current="page" @endif>Buscar</a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Panel</a>
                    @endif
                @endauth
            </nav>
            <button type="button" class="menu-btn" data-menu-toggle aria-controls="menu-movil" aria-expanded="false" aria-label="Abrir menú">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
        <nav id="menu-movil" class="mobile-nav" aria-label="Menú móvil" hidden>
            <div class="p-4"><x-search-form :action="route('search')" placeholder="Buscar lecciones" /></div>
            <a href="{{ route('home') }}#temas">Temas</a>
            <a href="{{ route('search') }}">Buscar</a>
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Panel de administración</a>
                @endif
            @endauth
        </nav>
    </header>

    <main id="contenido">
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="wrap flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2"><x-penguin class="h-6 w-6" /> <span>{{ config('app.name') }} · sin prisa, pero sin pausa.</span></div>
            <span>© {{ now()->year }} {{ config('app.name') }}</span>
        </div>
    </footer>
</body>
</html>
