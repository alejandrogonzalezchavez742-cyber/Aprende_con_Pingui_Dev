@extends('layouts.app')

@section('title', $topic->name)
@section('description', $topic->description ?: 'Lecciones de '.$topic->name.' en Aprende con Pingui Dev')

@section('content')
    <div class="wrap pt-8">
        <nav class="crumbs" aria-label="Migas de pan">
            <a href="{{ route('home') }}">Inicio</a> <span aria-hidden="true">/</span>
            @if ($topic->parent)
                <a href="{{ route('topics.show', $topic->parent) }}">{{ $topic->parent->name }}</a> <span aria-hidden="true">/</span>
            @endif
            <span aria-current="page">{{ $topic->name }}</span>
        </nav>

        <header class="mt-5 flex items-start gap-4">
            <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-ice text-3xl" aria-hidden="true"><x-topic-icon :topic="$topic" /></div>
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight sm:text-5xl">{{ $activeSub?->name ?? $topic->name }}</h1>
                @if ($activeSub)
                    <p class="mt-1 text-sm font-semibold text-muted">Subtema de {{ $topic->name }}</p>
                @endif
                @if (($activeSub ?? $topic)->description)
                    <p class="mt-2 max-w-2xl text-lg text-ink-2">{{ ($activeSub ?? $topic)->description }}</p>
                @endif
            </div>
        </header>

        @if ($topic->children->isNotEmpty())
            <div class="chips mt-6" aria-label="Subtemas">
                <a class="chip" href="{{ route('topics.show', $topic) }}{{ $term ? '?q='.urlencode($term) : '' }}" @if(!$activeSub) aria-current="true" @endif>Todo</a>
                @foreach ($topic->children as $sub)
                    <a class="chip" href="{{ route('topics.show', $topic) }}?sub={{ urlencode($sub->slug) }}{{ $term ? '&q='.urlencode($term) : '' }}" @if($activeSub?->is($sub)) aria-current="true" @endif>
                        {{ $sub->name }} <span class="opacity-60">{{ $sub->posts_count }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <x-search-form :action="route('topics.show', $topic)" :value="$term" :hidden="$activeSub ? ['sub' => $activeSub->slug] : []"
            class="mt-6 max-w-xl" placeholder="Buscar en {{ $activeSub?->name ?? $topic->name }}…" />

        @if ($term)
            <p class="mt-4 text-sm text-ink-2">{{ $posts->total() }} {{ $posts->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $term }}»</p>
        @endif

        @if ($posts->isEmpty())
            <div class="empty">{{ $term ? 'Nada por aquí con esa búsqueda. Prueba con otra palabra.' : 'Este tema aún no tiene lecciones.' }}</div>
        @else
            <div class="post-list">
                @foreach ($posts as $post)
                    <x-post-row :post="$post" :show-topic="$topic->children->isNotEmpty()" />
                @endforeach
            </div>
            {{ $posts->links() }}
        @endif
    </div>
@endsection
