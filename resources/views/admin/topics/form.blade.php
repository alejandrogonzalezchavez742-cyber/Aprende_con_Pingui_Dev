@extends('layouts.admin')

@section('title', $topic->exists ? 'Editar tema' : 'Nuevo tema')

@section('content')
    <a href="{{ route('admin.topics.index') }}" class="text-sm text-muted hover:text-ink">← Temas</a>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $topic->exists ? 'Editar «'.$topic->name.'»' : 'Nuevo tema o subtema' }}</h1>

    <form method="POST" action="{{ $topic->exists ? route('admin.topics.update', $topic) : route('admin.topics.store') }}"
          class="mt-6 grid max-w-2xl gap-5 rounded-3xl border border-line bg-snow p-6 sm:p-8">
        @csrf
        @if ($topic->exists) @method('PUT') @endif

        <label class="field">
            <span>¿Es un subtema de…?</span>
            <select name="parent_id" class="input">
                <option value="">— No, es un tema principal —</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected((string) old('parent_id', $topic->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                @endforeach
            </select>
            @error('parent_id') <span class="error">{{ $message }}</span> @enderror
        </label>

        <label class="field">
            <span>Nombre</span>
            <input class="input" name="name" value="{{ old('name', $topic->name) }}" required maxlength="80">
            @error('name') <span class="error">{{ $message }}</span> @enderror
        </label>

        <div class="field" data-icon-picker data-index="{{ asset('devicons/index.json') }}" data-base="{{ asset('devicons') }}">
            <span>Icono</span>
            <div class="flex flex-wrap items-center gap-3">
                <div class="icon-preview" data-icon-preview aria-hidden="true"></div>
                <label class="sr-only" for="icon">Icono (emoji o logo)</label>
                <input id="icon" class="input max-w-56" name="icon" value="{{ old('icon', $topic->icon) }}" maxlength="60" placeholder="Emoji, p. ej. 🐍" data-icon-input>
                <button type="button" class="btn btn-ghost" data-icon-open aria-expanded="false">Elegir logo de tecnología</button>
                <button type="button" class="btn btn-ghost" data-icon-clear>Quitar</button>
            </div>
            <small>Escribe un emoji (Win + .) o elige uno de los 657 logos de Devicon.</small>
            @error('icon') <span class="error">{{ $message }}</span> @enderror

            <div class="icon-panel" data-icon-panel hidden>
                <label class="sr-only" for="icon-search">Buscar logo</label>
                <input id="icon-search" type="search" class="input" placeholder="Busca: javascript, php, docker, react…" data-icon-search autocomplete="off">
                <div class="icon-grid" data-icon-grid role="listbox" aria-label="Logos"></div>
                <p class="text-xs text-muted" data-icon-count></p>
            </div>
        </div>

        <label class="field">
            <span>Descripción</span>
            <textarea class="input" name="description" rows="3" maxlength="280">{{ old('description', $topic->description) }}</textarea>
            @error('description') <span class="error">{{ $message }}</span> @enderror
        </label>

        <div class="grid gap-5 sm:grid-cols-[1fr_120px]">
            <label class="field">
                <span>Dirección (slug)</span>
                <input class="input" name="slug" value="{{ old('slug', $topic->slug) }}" maxlength="100" placeholder="se genera sola">
                <small>Solo letras, números y guiones.</small>
                @error('slug') <span class="error">{{ $message }}</span> @enderror
            </label>
            <label class="field">
                <span>Orden</span>
                <input class="input" type="number" name="position" min="0" max="9999" value="{{ old('position', $topic->position ?? 0) }}">
                @error('position') <span class="error">{{ $message }}</span> @enderror
            </label>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.topics.index') }}" class="btn btn-ghost">Cancelar</a>
            <button class="btn btn-primary" type="submit">Guardar</button>
        </div>
    </form>
@endsection
