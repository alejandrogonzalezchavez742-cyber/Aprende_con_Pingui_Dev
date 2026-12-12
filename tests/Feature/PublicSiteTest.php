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
}
