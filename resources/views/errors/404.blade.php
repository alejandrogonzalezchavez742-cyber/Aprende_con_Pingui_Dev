@extends('layouts.app')

@section('title', 'Página no encontrada')

@section('content')
    <section class="lost">
        <div class="order-2 md:order-1">
            <p class="code">ERROR 404</p>
            <h1 class="mt-3">Este iglú se vino abajo.</h1>
            <p class="mt-4 max-w-md text-lg text-ink-2">La página que buscas se derritió, cambió de sitio o nunca llegó a construirse. Nuestro pingüino tampoco la encuentra.</p>
            <x-search-form :action="route('search')" class="mt-6 max-w-md" placeholder="¿Qué estabas buscando?" />
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="btn btn-primary">Volver al inicio</a>
                <button type="button" class="btn btn-ghost" data-igloo-rebuild>Reconstruir el iglú</button>
            </div>
        </div>
        <div class="igloo-stage order-1 md:order-2">
            @include('partials.igloo')
        </div>
    </section>
@endsection
