@props(['action', 'value' => '', 'placeholder' => 'Busca un tema, un concepto, un comando…', 'hidden' => []])
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'searchbox']) }}>
    @foreach ($hidden as $name => $val)
        <input type="hidden" name="{{ $name }}" value="{{ $val }}">
    @endforeach
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <label class="sr-only" for="q-{{ md5($action) }}">Buscar</label>
    <input id="q-{{ md5($action) }}" type="search" name="q" value="{{ $value }}" maxlength="100" placeholder="{{ $placeholder }}" autocomplete="off" enterkeyhint="search">
    <button type="submit">Buscar</button>
</form>
