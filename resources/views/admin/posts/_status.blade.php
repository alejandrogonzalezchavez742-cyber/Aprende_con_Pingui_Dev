@if ($post->isPublished())
    <span class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800">Publicada</span>
@elseif ($post->published_at)
    <span class="rounded-md bg-amber-50 px-2 py-0.5 font-semibold text-amber-800">Programada {{ $post->published_at->translatedFormat('j M H:i') }}</span>
@else
    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">Borrador</span>
@endif
