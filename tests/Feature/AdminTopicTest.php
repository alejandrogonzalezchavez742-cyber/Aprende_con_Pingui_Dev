<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTopicTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_topic_with_auto_slug(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => 'Bases de Datos', 'icon' => '🗄️', 'description' => 'SQL y más'])
            ->assertRedirect(route('admin.topics.index'));

        $this->assertDatabaseHas('topics', ['name' => 'Bases de Datos', 'slug' => 'bases-de-datos', 'parent_id' => null]);
    }

    public function test_admin_can_create_a_subtopic(): void
    {
        $root = Topic::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => 'Joins', 'parent_id' => $root->id])
            ->assertRedirect();

        $this->assertDatabaseHas('topics', ['name' => 'Joins', 'parent_id' => $root->id]);
    }

    public function test_subtopics_cannot_be_nested_more_than_one_level(): void
    {
        $root = Topic::factory()->create();
        $sub = Topic::factory()->childOf($root)->create();

        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => 'Nieto', 'parent_id' => $sub->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_topic_cannot_be_its_own_parent(): void
    {
        $topic = Topic::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.topics.update', $topic), ['name' => $topic->name, 'parent_id' => $topic->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_topic_with_children_cannot_become_a_subtopic(): void
    {
        $a = Topic::factory()->create();
        Topic::factory()->childOf($a)->create();
        $b = Topic::factory()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.topics.update', $a), ['name' => $a->name, 'parent_id' => $b->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_topic_with_content_cannot_be_deleted(): void
    {
        $topic = Topic::factory()->create();
        Post::factory()->for($topic)->create();

        $this->actingAs($this->admin)->delete(route('admin.topics.destroy', $topic))->assertSessionHasErrors('topic');
        $this->assertModelExists($topic);
    }

    public function test_empty_topic_can_be_deleted(): void
    {
        $topic = Topic::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.topics.destroy', $topic))->assertRedirect();
        $this->assertModelMissing($topic);
    }

    public function test_topic_name_is_escaped_in_html(): void
    {
        $this->actingAs($this->admin)->post(route('admin.topics.store'), ['name' => '<script>alert(1)</script>', 'slug' => 'xss']);

        $this->get(route('topics.show', 'xss'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_topic_validation_rejects_bad_input(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => '', 'slug' => '../../etc', 'description' => str_repeat('a', 400), 'parent_id' => 9999])
            ->assertSessionHasErrors(['name', 'description', 'parent_id']);
    }

    public function test_topic_can_use_a_devicon_logo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => 'PHP', 'slug' => 'php', 'icon' => 'devicon:php'])
            ->assertSessionHasNoErrors();

        $this->get('/')->assertSee('devicons/php.svg', false);
        $this->get(route('topics.show', 'php'))->assertSee('devicons/php.svg', false);
    }

    public function test_emoji_icons_still_work(): void
    {
        $this->actingAs($this->admin)->post(route('admin.topics.store'), ['name' => 'Python', 'icon' => '🐍'])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('🐍');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badIcons(): array
    {
        return [
            'logo inexistente' => ['devicon:no-existe-esto'],
            'ruta con ../' => ['devicon:../../.env'],
            'mayúsculas/raros' => ['devicon:PHP<script>'],
            'html' => ['<img src=x onerror=alert(1)>'],
            'texto largo' => ['esto no es un emoji'],
        ];
    }

    #[DataProvider('badIcons')]
    public function test_invalid_icons_are_rejected(string $icon): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.topics.store'), ['name' => 'Malo', 'icon' => $icon])
            ->assertSessionHasErrors('icon');
        $this->assertDatabaseMissing('topics', ['name' => 'Malo']);
    }

    public function test_topic_form_has_the_logo_picker(): void
    {
        $this->actingAs($this->admin)->get(route('admin.topics.create'))
            ->assertOk()
            ->assertSee('data-icon-picker', false)
            ->assertSee('devicons/index.json', false);
    }
}
