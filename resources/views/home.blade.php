@extends('layouts.app')

@section('content')
    <section class="hero">
        <div>
            <p class="eyebrow">Aprende programación · en español</p>
            <h1>Aprende a programar, <em>un bloque de hielo</em> a la vez.</h1>
            <p>Lecciones cortas, ordenadas por temas y subtemas. Busca lo que necesitas y ve directo al grano.</p>
            <x-search-form :action="route('search')" class="mt-7 max-w-xl" />
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="absolute inset-x-6 bottom-2 h-10 rounded-[50%] bg-ice"></div>
            <x-penguin class="relative mx-auto h-72 w-72 drop-shadow-xl" />
        </div>
    </section>

    <section id="temas" class="wrap mt-6">
        <h2 class="section-title">Temas <span class="eyebrow">{{ $topics->count() }} en total</span></h2>
        @if ($topics->isEmpty())
            <div class="empty">Todavía no hay temas. ¡Vuelve pronto!</div>
        @else
            <div class="topic-grid">
                @foreach ($topics as $topic)
                    <article class="topic-card">
                        <div class="icon" aria-hidden="true"><x-topic-icon :topic="$topic" /></div>
                        <h3><a href="{{ route('topics.show', $topic) }}">{{ $topic->name }}</a></h3>
                        @if ($topic->description)
                            <p>{{ $topic->description }}</p>
                        @endif
                        @if ($topic->children->isNotEmpty())
                            <div class="chips">
                                @foreach ($topic->children as $sub)
                                    <a class="chip" href="{{ route('topics.show', $topic) }}?sub={{ urlencode($sub->slug) }}">{{ $sub->name }}</a>
                                @endforeach
                            </div>
                        @endif
                        <div class="meta">{{ $topic->lessons_total }} {{ $topic->lessons_total === 1 ? 'lección' : 'lecciones' }}@if ($topic->children->isNotEmpty()) · {{ $topic->children->count() }} {{ $topic->children->count() === 1 ? 'subtema' : 'subtemas' }}@endif</div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="wrap mt-16">
        <h2 class="section-title">Lo último</h2>
        @if ($latest->isEmpty())
            <div class="empty">Aún no hay publicaciones.</div>
        @else
            <div class="post-list">
                @foreach ($latest as $post)
                    <x-post-row :post="$post" />
                @endforeach
            </div>
        @endif
    </section>
@endsection
