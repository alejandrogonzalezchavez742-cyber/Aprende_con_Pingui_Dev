@extends('layouts.app')

@section('title', 'Estamos picando hielo')

@section('content')
    <section class="wrap flex max-w-xl flex-col items-center py-20 text-center">
        <x-penguin class="h-28 w-28" />
        <p class="code mt-6 font-mono text-sm font-semibold tracking-widest text-beak-ink">ERROR 503</p>
        <h1 class="mt-2 text-4xl font-extrabold tracking-tight">Estamos picando hielo</h1>
        <p class="mt-3 text-lg text-ink-2">Aprende con Pingui Dev está en mantenimiento. Vuelve en un rato.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-8">Volver al inicio</a>
    </section>
@endsection
