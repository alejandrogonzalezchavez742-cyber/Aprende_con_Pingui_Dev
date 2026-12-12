<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Topic;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'temas' => Topic::whereNull('parent_id')->count(),
                'subtemas' => Topic::whereNotNull('parent_id')->count(),
                'publicadas' => Post::published()->count(),
                'borradores' => Post::whereNull('published_at')->count(),
            ],
            'recent' => Post::with('topic')->latest('updated_at')->take(8)->get(),
        ]);
    }
}
