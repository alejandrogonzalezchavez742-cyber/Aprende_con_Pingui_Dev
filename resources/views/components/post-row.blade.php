@props(['post', 'showTopic' => true])
<article class="post-row">
    <h3><a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a></h3>
    @if ($post->excerpt)
        <p>{{ $post->excerpt }}</p>
    @endif
    <div class="meta">
        @if ($showTopic && $post->topic)
            <span class="tag">{{ $post->topic->name }}</span>
        @endif
        <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->translatedFormat('j M Y') }}</time>
        <span>· {{ $post->reading_minutes }} min de lectura</span>
    </div>
</article>
