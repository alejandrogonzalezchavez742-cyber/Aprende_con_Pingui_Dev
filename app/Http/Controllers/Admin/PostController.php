<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Post;
use App\Models\Topic;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'integer'],
        ]);

        $posts = Post::with('topic.parent')
            ->search($validated['q'] ?? null)
            ->when($validated['topic'] ?? null, fn ($q, $id) => $q->where('topic_id', $id))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'topics' => Topic::roots()->with('children')->get(),
            'filters' => $validated,
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.posts.editor', [
            'post' => new Post(['topic_id' => $request->integer('topic') ?: null]),
            'topics' => Topic::roots()->with('children')->get(),
        ]);
    }

    public function store(StorePostRequest $request): RedirectResponse
    {
        $post = new Post($this->attributes($request->validated()));
        $post->user_id = $request->user()->id;
        $post->save();

        return redirect()->route('admin.posts.edit', $post)->with('status', 'Publicación guardada.');
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.editor', [
            'post' => $post,
            'topics' => Topic::roots()->with('children')->get(),
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $post->update($this->attributes($request->validated(), $post));

        return redirect()->route('admin.posts.edit', $post)->with('status', 'Cambios guardados.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->route('admin.posts.index')->with('status', "«{$post->title}» eliminada.");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Post $post = null): array
    {
        $publishedAt = match ($data['status']) {
            'draft' => null,
            'scheduled' => Carbon::parse($data['published_at']),
            default => ($post?->isPublished() ? $post->published_at : now()),
        };

        return [
            'title' => $data['title'],
            'slug' => $data['slug'] ?: Slug::unique(Post::class, $data['title'], $post?->id),
            'topic_id' => $data['topic_id'],
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'published_at' => $publishedAt,
        ];
    }
}
