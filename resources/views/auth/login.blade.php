@extends('layouts.app')

@section('title', 'Acceso de administración')

@section('content')
    <section class="wrap flex max-w-md flex-col py-16">
        <x-penguin class="mx-auto h-20 w-20" />
        <h1 class="mt-5 text-center text-3xl font-extrabold tracking-tight">Acceso de administración</h1>
        <p class="mt-2 text-center text-ink-2">Solo el administrador puede publicar en Aprende con Pingui Dev.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 flex flex-col gap-5 rounded-3xl border border-line bg-snow p-6 sm:p-8" novalidate>
            @csrf
            <label class="field">
                <span>Correo</span>
                <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" maxlength="255" inputmode="email">
                @error('email') <span class="error" role="alert">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Contraseña</span>
                <input class="input" type="password" name="password" required autocomplete="current-password" maxlength="255">
                @error('password') <span class="error" role="alert">{{ $message }}</span> @enderror
            </label>
            <label class="flex items-center gap-2 text-sm text-ink-2">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-[var(--color-ink)]"> Mantener la sesión
            </label>
            <button class="btn btn-primary w-full" type="submit">Entrar</button>
        </form>
    </section>
@endsection
