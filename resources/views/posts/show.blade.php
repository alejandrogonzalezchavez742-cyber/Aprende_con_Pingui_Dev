@extends('layouts.app')

@section('title', $post->title)
@section('description', $post->excerpt)

@section('content')
    <div class="article-layout">
        <article>
            <header class="article-head">
                <nav class="crumbs" aria-label="Migas de pan">
                    <a href="{{ route('home') }}">Inicio</a> <span aria-hidden="true">/</span>
                    <a href="{{ route('topics.show', $root) }}">{{ $root->name }}</a>
                    @if ($post->topic->parent)
                        <span aria-hidden="true">/</span>
                        <a href="{{ route('topics.show', $root) }}?sub={{ urlencode($post->topic->slug) }}">{{ $post->topic->name }}</a>
                    @endif
                </nav>
                <h1>{{ $post->title }}</h1>
                <div class="meta">
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j \d\e F, Y') }}</time>
                    <span>· {{ $post->reading_minutes }} min de lectura</span>
                </div>
            </header>
            {{-- El HTML se saneó con HTMLPurifier al guardarse (lista blanca estricta). --}}
            <div class="prose-pingui mt-8">{!! $post->body !!}</div>
        </article>

        <aside class="flex flex-col gap-5 lg:sticky lg:top-24 lg:self-start lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto">
            <x-search-form :action="route('topics.show', $root)" placeholder="Buscar en {{ $root->name }}" />
            @if ($root->children->isNotEmpty())
                <nav class="aside-box aside-index" aria-label="Subtemas de {{ $root->name }}">
                    <h2>Subtemas de {{ $root->name }}</h2>
                    @foreach ($root->children as $sub)
                        <div class="aside-group">
                            <a class="aside-group-title" href="{{ route('topics.show', $root) }}?sub={{ urlencode($sub->slug) }}" @if($sub->is($post->topic)) aria-current="true" @endif>
                                {{ $sub->name }} <span class="opacity-60">{{ $sub->posts->count() }}</span>
                            </a>
                            @if ($sub->posts->isNotEmpty())
                                <ol>
                                    @foreach ($sub->posts as $item)
                                        <li><a href="{{ route('posts.show', $item) }}" @if($item->is($post)) aria-current="page" @endif>{{ $item->title }}</a></li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    @endforeach
                </nav>
            @elseif ($related->isNotEmpty())
                <div class="aside-box">
                    <h2>Sigue aprendiendo</h2>
                    @foreach ($related as $item)
                        <a href="{{ route('posts.show', $item) }}">{{ $item->title }}</a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
@endsection
