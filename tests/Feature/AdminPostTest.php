<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->topic = Topic::factory()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Mi primera lección',
            'topic_id' => $this->topic->id,
            'body' => '<h2>Hola</h2><p>Contenido <strong>importante</strong>.</p>',
            'status' => 'published',
        ], $overrides);
    }

    public function test_editor_page_renders_word_like_toolbar(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.posts.create'))
            ->assertOk()
            ->assertSee('data-editor', false)
            ->assertSee('data-cmd="bold"', false)
            ->assertSee('data-cmd="table"', false)
            ->assertSee('data-cmd="image"', false);
    }

    public function test_admin_can_publish_a_post(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload())->assertRedirect();

        $post = Post::firstWhere('slug', 'mi-primera-leccion');
        $this->assertNotNull($post);
        $this->assertTrue($post->isPublished());
        $this->assertSame($this->admin->id, $post->user_id);
        $this->assertStringContainsString('<strong>importante</strong>', $post->body);
        $this->get(route('posts.show', $post))->assertOk()->assertSee('importante');
    }

    public function test_admin_can_save_a_draft(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['status' => 'draft']));

        $post = Post::firstOrFail();
        $this->assertNull($post->published_at);
        $this->get(route('posts.show', $post))->assertNotFound();
    }

    public function test_admin_can_schedule_a_post(): void
    {
        $date = now()->addDays(3)->format('Y-m-d\TH:i');
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['status' => 'scheduled', 'published_at' => $date]));

        $post = Post::firstOrFail();
        $this->assertFalse($post->isPublished());
        $this->assertTrue($post->published_at->isFuture());
    }

    public function test_scheduling_in_the_past_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.posts.store'), $this->payload(['status' => 'scheduled', 'published_at' => now()->subDay()->toDateTimeString()]))
            ->assertSessionHasErrors('published_at');
    }

    public function test_admin_can_update_a_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.posts.update', $post), $this->payload(['title' => 'Título nuevo', 'slug' => $post->slug]))
            ->assertRedirect(route('admin.posts.edit', $post->slug));

        $this->assertSame('Título nuevo', $post->fresh()->title);
    }

    public function test_republishing_keeps_original_publish_date(): void
    {
        $post = Post::factory()->create(['published_at' => now()->subMonth()]);
        $original = $post->published_at->toDateTimeString();

        $this->actingAs($this->admin)->put(route('admin.posts.update', $post), $this->payload(['slug' => $post->slug]));

        $this->assertSame($original, $post->fresh()->published_at->toDateTimeString());
    }

    public function test_admin_can_delete_a_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index'));
        $this->assertModelMissing($post);
    }

    public function test_slugs_are_unique(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload());
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload());

        $this->assertEqualsCanonicalizing(['mi-primera-leccion', 'mi-primera-leccion-2'], Post::pluck('slug')->all());
    }

    public function test_validation_rejects_invalid_post(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.posts.store'), ['title' => 'x', 'topic_id' => 999, 'body' => '', 'status' => 'hacker'])
            ->assertSessionHasErrors(['title', 'topic_id', 'body', 'status']);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_server_computed_fields_cannot_be_forged(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload([
            'user_id' => $other->id,
            'reading_minutes' => 999,
            'body_text' => 'falso',
        ]));

        $post = Post::firstOrFail();
        $this->assertSame($this->admin->id, $post->user_id);
        $this->assertSame(1, $post->reading_minutes);
        $this->assertStringNotContainsString('falso', $post->body_text);
    }

    public function test_malicious_html_from_editor_is_sanitized_before_saving(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload([
            'body' => '<p onclick="steal()">Hola</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">clic</a><iframe src="https://evil.test"></iframe>',
        ]));

        $body = Post::firstOrFail()->body;
        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<iframe'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $body);
        }
        $this->assertStringContainsString('Hola', $body);
    }

    public function test_admin_post_list_search_works(): void
    {
        Post::factory()->create(['title' => 'Aprende Docker']);
        Post::factory()->create(['title' => 'Aprende Rust']);

        $this->actingAs($this->admin)->get(route('admin.posts.index', ['q' => 'docker']))
            ->assertOk()->assertSee('Aprende Docker')->assertDontSee('Aprende Rust');
    }
}
