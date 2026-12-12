@extends('layouts.admin')

@section('title', 'Temas')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-3xl font-extrabold tracking-tight">Temas y subtemas</h1>
        <a href="{{ route('admin.topics.create') }}" class="btn btn-accent">+ Nuevo tema</a>
    </div>

    @if ($topics->isEmpty())
        <div class="empty">Crea tu primer tema (por ejemplo «JavaScript») y luego añádele subtemas.</div>
    @endif

    <div class="mt-6 flex flex-col gap-4">
        @foreach ($topics as $topic)
            <section class="rounded-3xl border border-line bg-snow">
                <div class="flex flex-wrap items-center gap-3 p-5">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-ice text-xl" aria-hidden="true"><x-topic-icon :topic="$topic" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold">{{ $topic->name }}</h2>
                        <p class="text-sm text-muted">/temas/{{ $topic->slug }} · {{ $topic->posts_count }} publicaciones</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a class="btn btn-ghost" href="{{ route('admin.topics.create', ['parent' => $topic->id]) }}">+ Subtema</a>
                        <a class="btn btn-ghost" href="{{ route('admin.topics.edit', $topic) }}">Editar</a>
                        @include('admin.topics._delete', ['topic' => $topic])
                    </div>
                </div>
                @if ($topic->children->isNotEmpty())
                    <ul class="divide-y divide-line border-t border-line">
                        @foreach ($topic->children as $sub)
                            <li class="flex flex-wrap items-center gap-3 py-3 pl-8 pr-5 sm:pl-16">
                                <span class="text-muted" aria-hidden="true">↳</span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold">{{ $sub->name }}</p>
                                    <p class="text-sm text-muted">{{ $sub->posts_count }} publicaciones</p>
                                </div>
                                <a class="btn btn-ghost" href="{{ route('admin.posts.create', ['topic' => $sub->id]) }}">Escribir aquí</a>
                                <a class="btn btn-ghost" href="{{ route('admin.topics.edit', $sub) }}">Editar</a>
                                @include('admin.topics._delete', ['topic' => $sub])
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>
@endsection
