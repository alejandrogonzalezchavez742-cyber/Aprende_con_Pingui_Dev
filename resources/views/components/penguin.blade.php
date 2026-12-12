@props(['title' => null])
{{-- Mascota de Aprende con Pingui Dev (pixel art) --}}
<img src="{{ asset('images/pingui.png') }}" width="119" height="181"
     alt="{{ $title ?? '' }}" @unless($title) aria-hidden="true" @endunless
     {{ $attributes->merge(['class' => 'pingui-img']) }}>
