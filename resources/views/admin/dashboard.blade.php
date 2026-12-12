@extends('layouts.admin')

@section('title', 'Resumen')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Hola, {{ auth()->user()->name }}</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Tu iglú de contenidos</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.topics.create') }}" class="btn btn-ghost">Nuevo tema</a>
            <a href="{{ route('admin.posts.create') }}" class="btn btn-accent">✎ Nueva publicación</a>
        </div>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($stats as $label => $value)
            <div class="rounded-2xl border border-line bg-snow p-5">
                <dt class="text-sm font-medium capitalize text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-3xl font-extrabold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <h2 class="mt-10 text-xl font-bold">Editado recientemente</h2>
    @if ($recent->isEmpty())
        <div class="empty">Aún no hay publicaciones. <a class="underline" href="{{ route('admin.posts.create') }}">Escribe la primera</a>.</div>
    @else
        <div class="post-list">
            @foreach ($recent as $post)
                <div class="post-row flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 class="truncate"><a href="{{ route('admin.posts.edit', $post) }}">{{ $post->title }}</a></h3>
                        <div class="meta"><span class="tag">{{ $post->topic->name }}</span> @include('admin.posts._status', ['post' => $post]) <span>editado {{ $post->updated_at->diffForHumans() }}</span></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
