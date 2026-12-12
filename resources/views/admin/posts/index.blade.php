@extends('layouts.admin')

@section('title', 'Publicaciones')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-3xl font-extrabold tracking-tight">Publicaciones</h1>
        <a href="{{ route('admin.posts.create') }}" class="btn btn-accent">✎ Nueva publicación</a>
    </div>

    <form method="GET" class="mt-6 grid gap-3 sm:grid-cols-[1fr_240px_auto]" role="search">
        <label class="sr-only" for="q">Buscar</label>
        <input id="q" class="input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Buscar por título o contenido">
        <label class="sr-only" for="topic">Tema</label>
        <select id="topic" class="input" name="topic">
            <option value="">Todos los temas</option>
            @foreach ($topics as $t)
                <option value="{{ $t->id }}" @selected(($filters['topic'] ?? null) == $t->id)>{{ $t->name }}</option>
                @foreach ($t->children as $sub)
                    <option value="{{ $sub->id }}" @selected(($filters['topic'] ?? null) == $sub->id)>&nbsp;&nbsp;↳ {{ $sub->name }}</option>
                @endforeach
            @endforeach
        </select>
        <button class="btn btn-primary" type="submit">Filtrar</button>
    </form>

    @if ($posts->isEmpty())
        <div class="empty">No hay publicaciones con esos filtros.</div>
    @else
        <div class="post-list">
            @foreach ($posts as $post)
                <div class="post-row flex flex-wrap items-center gap-3">
                    <div class="min-w-0 flex-1">
                        <h3><a href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a></h3>
                        <div class="meta">
                            <span class="tag">{{ $post->topic->parent ? $post->topic->parent->name.' › ' : '' }}{{ $post->topic->name }}</span>
                            @include('admin.posts._status', ['post' => $post])
                            <span>{{ $post->reading_minutes }} min</span>
                        </div>
                    </div>
                    @if ($post->isPublished())
                        <a class="btn btn-ghost relative z-10" href="{{ route('posts.show', $post) }}" target="_blank" rel="noopener">Ver</a>
                    @endif
                </div>
            @endforeach
        </div>
        {{ $posts->links() }}
    @endif
@endsection
