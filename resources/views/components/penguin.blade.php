@props(['title' => null])
<svg viewBox="0 0 64 64" {{ $attributes }} @if($title) role="img" aria-label="{{ $title }}" @else aria-hidden="true" @endif>
    <ellipse cx="32" cy="36" rx="20" ry="24" fill="#0f1e33"/>
    <ellipse cx="32" cy="40" rx="13" ry="18" fill="#fff"/>
    <circle cx="26" cy="25" r="3.2" fill="#fff"/><circle cx="38" cy="25" r="3.2" fill="#fff"/>
    <circle cx="26.8" cy="25.4" r="1.6" fill="#0f1e33"/><circle cx="37.2" cy="25.4" r="1.6" fill="#0f1e33"/>
    <path d="M27.5 30.5 L32 35 L36.5 30.5 Z" fill="#f2762e"/>
    <path d="M22 60 q4 -4 8 0 Z M34 60 q4 -4 8 0 Z" fill="#f2762e"/>
    <path d="M12.5 36 q-5 9 1 16 q2 -8 1.5 -16 Z M51.5 36 q5 9 -1 16 q-2 -8 -1.5 -16 Z" fill="#0f1e33"/>
</svg>
