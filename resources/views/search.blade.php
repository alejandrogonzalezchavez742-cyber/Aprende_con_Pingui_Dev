@extends('layouts.app')

@section('title', $term ? 'Buscar: '.$term : 'Buscar')

@section('content')
    <div class="wrap max-w-3xl pt-10">
        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Buscar</h1>
        <x-search-form :action="route('search')" :value="$term" class="mt-5" data-search-page />

        <div data-search-results>

        @if ($posts === null)
            <p class="mt-6 text-ink-2">Escribe una palabra: por ejemplo <a class="underline" href="{{ route('search', ['q' => 'variables']) }}">variables</a> o <a class="underline" href="{{ route('search', ['q' => 'git']) }}">git</a>.</p>
        @elseif ($posts->isEmpty())
            <div class="empty">No encontramos nada para «{{ $term }}». Prueba con otra palabra.</div>
        @else
            <p class="mt-6 text-sm text-ink-2">{{ $posts->total() }} {{ $posts->total() === 1 ? 'resultado' : 'resultados' }} para «{{ $term }}»</p>
            <div class="post-list">
                @foreach ($posts as $post)
                    <x-post-row :post="$post" />
                @endforeach
            </div>
            {{ $posts->links() }}
        @endif
        </div>
    </div>
@endsection
