@extends('layouts.app')

@section('title', 'La sesión se congeló')

@section('content')
    <section class="wrap flex max-w-xl flex-col items-center py-20 text-center">
        <x-penguin class="h-28 w-28" />
        <p class="code mt-6 font-mono text-sm font-semibold tracking-widest text-beak-ink">ERROR 419</p>
        <h1 class="mt-2 text-4xl font-extrabold tracking-tight">La sesión se congeló</h1>
        <p class="mt-3 text-lg text-ink-2">Tu sesión caducó. Recarga la página e inténtalo de nuevo.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-8">Volver al inicio</a>
    </section>
@endsection
