@extends('layouts.app')

@section('title', 'Más despacio, pingüino')

@section('content')
    <section class="wrap flex max-w-xl flex-col items-center py-20 text-center">
        <x-penguin class="h-28 w-28" />
        <p class="code mt-6 font-mono text-sm font-semibold tracking-widest text-beak-ink">ERROR 429</p>
        <h1 class="mt-2 text-4xl font-extrabold tracking-tight">Más despacio, pingüino</h1>
        <p class="mt-3 text-lg text-ink-2">Demasiadas peticiones seguidas. Espera un momento.</p>
        <a href="{{ route('home') }}" class="btn btn-primary mt-8">Volver al inicio</a>
    </section>
@endsection
