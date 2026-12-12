@props(['topic'])
{{-- Logo de Devicon (servido desde /devicons) o, si no, el emoji del tema --}}
@if ($name = $topic->deviconName())
    <img src="{{ asset('devicons/'.$name.'.svg') }}" alt="" aria-hidden="true" {{ $attributes->merge(['class' => 'topic-logo']) }}>
@else
    <span aria-hidden="true">{{ $topic->icon ?: '🧊' }}</span>
@endif
