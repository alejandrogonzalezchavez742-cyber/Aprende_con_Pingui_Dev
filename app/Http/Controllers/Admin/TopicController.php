<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTopicRequest;
use App\Http\Requests\Admin\UpdateTopicRequest;
use App\Models\Topic;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopicController extends Controller
{
    public function index(): View
    {
        $topics = Topic::roots()
            ->withCount('posts')
            ->with(['children' => fn ($q) => $q->withCount('posts')])
            ->get();

        return view('admin.topics.index', compact('topics'));
    }

    public function create(Request $request): View
    {
        return view('admin.topics.form', [
            'topic' => new Topic(['parent_id' => $request->integer('parent') ?: null]),
            'parents' => Topic::roots()->get(),
        ]);
    }

    public function store(StoreTopicRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: Slug::unique(Topic::class, $data['name']);
        $data['position'] ??= 0;

        $topic = Topic::create($data);

        return redirect()->route('admin.topics.index')
            ->with('status', ($topic->isSubtopic() ? 'Subtema' : 'Tema')." «{$topic->name}» creado.");
    }

    public function edit(Topic $topic): View
    {
        return view('admin.topics.form', [
            'topic' => $topic,
            'parents' => Topic::roots()->whereKeyNot($topic->id)->get(),
        ]);
    }

    public function update(UpdateTopicRequest $request, Topic $topic): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: Slug::unique(Topic::class, $data['name'], $topic->id);
        $data['position'] ??= 0;

        $topic->update($data);

        return redirect()->route('admin.topics.index')->with('status', "«{$topic->name}» actualizado.");
    }

    public function destroy(Topic $topic): RedirectResponse
    {
        if ($topic->children()->exists() || $topic->posts()->exists()) {
            return back()->withErrors(['topic' => "«{$topic->name}» tiene subtemas o publicaciones. Muévelos o bórralos primero."]);
        }

        $topic->delete();

        return redirect()->route('admin.topics.index')->with('status', "«{$topic->name}» eliminado.");
    }
}
