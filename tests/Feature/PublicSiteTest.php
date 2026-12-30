<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_lists_root_topics_with_their_subtopics(): void
    {
        $js = Topic::factory()->create(['name' => 'JavaScript']);
        Topic::factory()->childOf($js)->create(['name' => 'Asincronía']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Pingui')
            ->assertSee('JavaScript')
            ->assertSee('Asincronía');
    }

    public function test_published_post_is_visible(): void
    {
        $post = Post::factory()->create(['title' => 'Promesas explicadas']);

        $this->get(route('posts.show', $post))->assertOk()->assertSee('Promesas explicadas');
    }

    public function test_draft_post_is_not_visible_to_public(): void
    {
        $post = Post::factory()->draft()->create();

        $this->get(route('posts.show', $post))->assertNotFound();
        $this->get('/')->assertDontSee($post->title);
    }

    public function test_scheduled_post_is_hidden_until_its_date(): void
    {
        $post = Post::factory()->create(['published_at' => now()->addDay()]);

        $this->get(route('posts.show', $post))->assertNotFound();

        $this->travel(2)->days();
        $this->get(route('posts.show', $post))->assertOk();
    }

    public function test_topic_page_shows_posts_from_topic_and_its_subtopics(): void
    {
        $root = Topic::factory()->create();
        $sub = Topic::factory()->childOf($root)->create();
        $a = Post::factory()->for($root)->create();
        $b = Post::factory()->for($sub)->create();
        $other = Post::factory()->create();

        $this->get(route('topics.show', $root))
            ->assertOk()
            ->assertSee($a->title)
            ->assertSee($b->title)
            ->assertDontSee($other->title);
    }

    public function test_topic_page_can_filter_by_subtopic(): void
    {
        $root = Topic::factory()->create();
        $sub = Topic::factory()->childOf($root)->create();
        $inRoot = Post::factory()->for($root)->create();
        $inSub = Post::factory()->for($sub)->create();

        $this->get(route('topics.show', $root).'?sub='.$sub->slug)
            ->assertOk()
            ->assertSee($inSub->title)
            ->assertDontSee($inRoot->title);
    }

    public function test_site_is_mobile_ready(): void
    {
        $this->get('/')
            ->assertSee('name="viewport"', false)
            ->assertSee('width=device-width', false)
            ->assertSee('data-menu-toggle', false);
    }

    public function test_topic_lists_lessons_in_course_order_oldest_first(): void
    {
        $topic = Topic::factory()->create();
        $first = Post::factory()->for($topic)->create(['title' => 'Primera lección', 'published_at' => now()->subDays(3)]);
        $second = Post::factory()->for($topic)->create(['title' => 'Segunda lección', 'published_at' => now()->subDays(2)]);
        $third = Post::factory()->for($topic)->create(['title' => 'Tercera lección', 'published_at' => now()->subDay()]);

        $this->get(route('topics.show', $topic))
            ->assertSeeInOrder([$first->title, $second->title, $third->title]);
    }

    public function test_keep_learning_shows_the_next_lessons_first(): void
    {
        $topic = Topic::factory()->create();
        $lessons = collect(range(1, 5))->map(fn (int $i) => Post::factory()->for($topic)->create([
            'title' => "Lección número {$i}",
            'published_at' => now()->subDays(10 - $i),
        ]));

        $this->get(route('posts.show', $lessons[2]))
            ->assertSeeInOrder(['Sigue aprendiendo', 'Lección número 4', 'Lección número 5', 'Lección número 2', 'Lección número 1']);
    }

    public function test_lesson_sidebar_lists_every_subtopic_with_its_lessons(): void
    {
        $root = Topic::factory()->create(['name' => 'Tema raíz']);
        $first = Topic::factory()->create(['parent_id' => $root->id, 'name' => 'Subtema uno', 'position' => 1]);
        $second = Topic::factory()->create(['parent_id' => $root->id, 'name' => 'Subtema dos', 'position' => 2]);
        $current = Post::factory()->for($first)->create(['title' => 'Lección del uno', 'published_at' => now()->subDays(2)]);
        Post::factory()->for($second)->create(['title' => 'Lección del dos', 'published_at' => now()->subDay()]);

        $this->get(route('posts.show', $current))
            ->assertSeeInOrder(['Subtemas de Tema raíz', 'Subtema uno', 'Lección del uno', 'Subtema dos', 'Lección del dos'])
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Sigue aprendiendo');
    }
}
