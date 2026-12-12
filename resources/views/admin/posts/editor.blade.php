@extends('layouts.admin', ['extraAssets' => ['resources/js/editor.js']])

@section('title', $post->exists ? 'Editar: '.$post->title : 'Nueva publicación')

@php
    $status = old('status', $post->isPublished() ? 'published' : ($post->published_at ? 'scheduled' : 'draft'));
    $icon = fn (string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
    $i = [
        'undo' => $icon('<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>'),
        'redo' => $icon('<path d="m15 14 5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 0 0 0 11H13"/>'),
        'ul' => $icon('<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>'),
        'ol' => $icon('<path d="M10 6h10M10 12h10M10 18h10"/><path d="M4 4h1v5M4 9h2M4 14h2l-2 3h2"/>'),
        'quote' => $icon('<path d="M7 7H4v6h3l-1 4M17 7h-3v6h3l-1 4"/>'),
        'left' => $icon('<path d="M4 6h16M4 10h10M4 14h16M4 18h10"/>'),
        'center' => $icon('<path d="M4 6h16M7 10h10M4 14h16M7 18h10"/>'),
        'right' => $icon('<path d="M4 6h16M10 10h10M4 14h16M10 18h10"/>'),
        'justify' => $icon('<path d="M4 6h16M4 10h16M4 14h16M4 18h16"/>'),
        'link' => $icon('<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>'),
        'image' => $icon('<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/>'),
        'table' => $icon('<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M3 15h18M9 4v16M15 4v16"/>'),
        'hr' => $icon('<path d="M4 12h16"/>'),
        'code' => $icon('<path d="m8 8-4 4 4 4M16 8l4 4-4 4"/>'),
        'imgLeft' => $icon('<rect x="3" y="5" width="8" height="8" rx="1"/><path d="M14 6h7M14 10h7M14 14h7M3 18h18"/>'),
        'imgCenter' => $icon('<rect x="7" y="4" width="10" height="9" rx="1"/><path d="M3 17h18M6 21h12"/>'),
        'imgRight' => $icon('<rect x="13" y="5" width="8" height="8" rx="1"/><path d="M3 6h7M3 10h7M3 14h7M3 18h18"/>'),
        'clear' => $icon('<path d="M4 7V5h12v2M10 5l-3 14M14 19H6M16 14l5 5M21 14l-5 5"/>'),
    ];
@endphp

@section('content')
<form method="POST" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}"
      class="word" data-editor-form data-upload-url="{{ route('admin.images.store') }}" data-draft-key="pingui-draft-{{ $post->id ?? 'new' }}">
    @csrf
    @if ($post->exists) @method('PUT') @endif
    <input type="hidden" name="body" value="{{ old('body', $post->body) }}" data-editor-input>

    {{-- Barra de título, como en un procesador de textos --}}
    <div class="word-titlebar">
        <a href="{{ route('admin.posts.index') }}" class="word-back" aria-label="Volver a publicaciones">←</a>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold" data-doc-name>{{ old('title', $post->title) ?: 'Documento sin título' }}</p>
            <p class="text-xs text-muted" data-save-state>{{ $post->exists ? 'Guardado '.$post->updated_at->diffForHumans() : 'Sin guardar' }}</p>
        </div>
        <button type="button" class="btn btn-ghost lg:!hidden" data-toggle-panel aria-controls="word-panel" aria-expanded="false">Ajustes</button>
        <button type="submit" class="btn btn-primary" title="Ctrl + S">Guardar</button>
    </div>

    {{-- Cinta de opciones --}}
    <div class="word-ribbon" role="toolbar" aria-label="Formato del documento">
        <div class="rg"><button type="button" data-cmd="undo" title="Deshacer (Ctrl+Z)">{!! $i['undo'] !!}</button><button type="button" data-cmd="redo" title="Rehacer (Ctrl+Y)">{!! $i['redo'] !!}</button></div>
        <div class="rg">
            <label class="sr-only" for="block-style">Estilo</label>
            <select id="block-style" data-block-style title="Estilo de párrafo">
                <option value="p">Normal</option>
                <option value="2">Título 1</option>
                <option value="3">Título 2</option>
                <option value="4">Título 3</option>
                <option value="pre">Código</option>
            </select>
        </div>
        <div class="rg">
            <button type="button" data-cmd="bold" title="Negrita (Ctrl+B)"><b>N</b></button>
            <button type="button" data-cmd="italic" title="Cursiva (Ctrl+I)"><i class="font-serif">K</i></button>
            <button type="button" data-cmd="underline" title="Subrayado (Ctrl+U)"><u>S</u></button>
            <button type="button" data-cmd="strike" title="Tachado"><s>abc</s></button>
            <button type="button" data-cmd="highlight" title="Resaltar"><span class="hl">ab</span></button>
            <button type="button" data-cmd="code" title="Código en línea">{!! $i['code'] !!}</button>
            <button type="button" data-cmd="clear" title="Borrar formato">{!! $i['clear'] !!}</button>
        </div>
        <div class="rg">
            <button type="button" data-cmd="bulletList" title="Viñetas">{!! $i['ul'] !!}</button>
            <button type="button" data-cmd="orderedList" title="Numeración">{!! $i['ol'] !!}</button>
            <button type="button" data-cmd="blockquote" title="Cita">{!! $i['quote'] !!}</button>
        </div>
        <div class="rg">
            <button type="button" data-cmd="align-left" title="Alinear a la izquierda">{!! $i['left'] !!}</button>
            <button type="button" data-cmd="align-center" title="Centrar">{!! $i['center'] !!}</button>
            <button type="button" data-cmd="align-right" title="Alinear a la derecha">{!! $i['right'] !!}</button>
            <button type="button" data-cmd="align-justify" title="Justificar">{!! $i['justify'] !!}</button>
        </div>
        <div class="rg">
            <button type="button" data-cmd="link" title="Insertar enlace (Ctrl+K)">{!! $i['link'] !!}</button>
            <button type="button" data-cmd="image" title="Insertar imagen">{!! $i['image'] !!}</button>
            <button type="button" data-cmd="table" title="Insertar tabla">{!! $i['table'] !!}</button>
            <button type="button" data-cmd="hr" title="Línea separadora">{!! $i['hr'] !!}</button>
        </div>
        <div class="rg" data-table-tools hidden>
            <button type="button" data-cmd="addRow" title="Añadir fila">+ fila</button>
            <button type="button" data-cmd="addCol" title="Añadir columna">+ col</button>
            <button type="button" data-cmd="delRow" title="Quitar fila">− fila</button>
            <button type="button" data-cmd="delCol" title="Quitar columna">− col</button>
            <button type="button" data-cmd="delTable" title="Eliminar tabla">✕ tabla</button>
        </div>
        <div class="rg" data-image-tools hidden aria-label="Imagen">
            <span class="rg-label">Imagen</span>
            <button type="button" data-cmd="img-left" title="A la izquierda, texto a la derecha">{!! $i['imgLeft'] !!}</button>
            <button type="button" data-cmd="img-center" title="Centrada, sin texto al lado">{!! $i['imgCenter'] !!}</button>
            <button type="button" data-cmd="img-right" title="A la derecha, texto a la izquierda">{!! $i['imgRight'] !!}</button>
            <button type="button" data-cmd="img-s" title="Pequeña (⅓)">S</button>
            <button type="button" data-cmd="img-m" title="Mediana (½)">M</button>
            <button type="button" data-cmd="img-l" title="Grande (¾)">L</button>
            <button type="button" data-cmd="img-full" title="Ancho completo">100%</button>
            <button type="button" data-cmd="imgAlt" title="Texto alternativo">Alt</button>
            <button type="button" data-cmd="imgDelete" title="Quitar imagen">✕</button>
        </div>
        <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" data-image-input hidden>
    </div>

    <div class="word-body">
        {{-- La hoja --}}
        <div class="word-canvas">
            <div class="word-page">
                @if ($errors->any())
                    <div class="flash-error">Revisa los campos marcados.@error('body') {{ $message }}@enderror</div>
                @endif
                <label class="sr-only" for="title">Título</label>
                <textarea id="title" name="title" rows="1" class="word-title" placeholder="Título de la lección" maxlength="160" required data-title>{{ old('title', $post->title) }}</textarea>
                @error('title') <span class="error">{{ $message }}</span> @enderror
                <div class="prose-pingui word-content" data-editor></div>
            </div>
        </div>

        {{-- Panel de propiedades --}}
        <aside id="word-panel" class="word-panel" data-panel>
            <label class="field">
                <span>Tema o subtema</span>
                <select name="topic_id" class="input" required>
                    <option value="">Elige dónde va…</option>
                    @foreach ($topics as $t)
                        <optgroup label="{{ $t->name }}">
                            <option value="{{ $t->id }}" @selected((string) old('topic_id', $post->topic_id) === (string) $t->id)>{{ $t->name }} (general)</option>
                            @foreach ($t->children as $sub)
                                <option value="{{ $sub->id }}" @selected((string) old('topic_id', $post->topic_id) === (string) $sub->id)>↳ {{ $sub->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('topic_id') <span class="error">{{ $message }}</span> @enderror
                @if ($topics->isEmpty())
                    <small>Primero <a class="underline" href="{{ route('admin.topics.create') }}">crea un tema</a>.</small>
                @endif
            </label>

            <fieldset class="field">
                <span>Estado</span>
                <div class="seg">
                    @foreach (['draft' => 'Borrador', 'published' => 'Publicar', 'scheduled' => 'Programar'] as $value => $label)
                        <label><input type="radio" name="status" value="{{ $value }}" @checked($status === $value) data-status> <span>{{ $label }}</span></label>
                    @endforeach
                </div>
                @error('status') <span class="error">{{ $message }}</span> @enderror
            </fieldset>

            <label class="field" data-schedule @if($status !== 'scheduled') hidden @endif>
                <span>Publicar el</span>
                <input class="input" type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at && ! $post->isPublished() ? $post->published_at->format('Y-m-d\TH:i') : '') }}">
                @error('published_at') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">
                <span>Resumen</span>
                <textarea class="input" name="excerpt" rows="3" maxlength="300" placeholder="Si lo dejas vacío se genera solo">{{ old('excerpt', $post->excerpt) }}</textarea>
                @error('excerpt') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">
                <span>Dirección (slug)</span>
                <input class="input" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="180" placeholder="se genera sola">
                @error('slug') <span class="error">{{ $message }}</span> @enderror
            </label>

            @if ($post->exists && $post->isPublished())
                <a class="btn btn-ghost w-full" href="{{ route('posts.show', $post) }}" target="_blank" rel="noopener">Ver publicada ↗</a>
            @endif
            @if ($post->exists)
                <button type="submit" form="delete-post" class="btn btn-danger w-full">Eliminar publicación</button>
            @endif
        </aside>
    </div>

    <div class="word-status" aria-live="polite">
        <span data-words>0 palabras</span><span data-chars>0 caracteres</span><span data-reading>1 min de lectura</span>
    </div>
</form>

@if ($post->exists)
    <form id="delete-post" method="POST" action="{{ route('admin.posts.destroy', $post) }}" data-confirm="¿Eliminar «{{ $post->title }}»? No se puede deshacer.">
        @csrf
        @method('DELETE')
    </form>
@endif

<dialog class="word-dialog" data-link-dialog>
    <form method="dialog">
        <h2 class="text-lg font-bold">Insertar enlace</h2>
        <label class="field mt-3"><span>Dirección</span><input class="input" type="url" placeholder="https://…" data-link-url></label>
        <div class="mt-4 flex justify-end gap-2">
            <button class="btn btn-ghost" value="remove">Quitar enlace</button>
            <button class="btn btn-ghost" value="cancel">Cancelar</button>
            <button class="btn btn-primary" value="ok">Aplicar</button>
        </div>
    </form>
</dialog>
@endsection
