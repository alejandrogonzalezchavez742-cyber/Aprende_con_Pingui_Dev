<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adminRoutes(): array
    {
        return [
            'panel' => ['get', '/admin'],
            'lista posts' => ['get', '/admin/publicaciones'],
            'crear post' => ['get', '/admin/publicaciones/create'],
            'guardar post' => ['post', '/admin/publicaciones'],
            'lista temas' => ['get', '/admin/temas'],
            'guardar tema' => ['post', '/admin/temas'],
            'subir imagen' => ['post', '/admin/imagenes'],
        ];
    }

    #[DataProvider('adminRoutes')]
    public function test_guests_are_redirected_to_login(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertRedirect(route('admin.login'));
    }

    #[DataProvider('adminRoutes')]
    public function test_regular_users_are_forbidden(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->create())->{$method}($uri)->assertForbidden();
    }

    public function test_regular_user_cannot_update_or_delete_a_post(): void
    {
        $post = Post::factory()->create(['title' => 'Original']);
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.posts.update', $post), ['title' => 'Hackeado', 'body' => 'x', 'topic_id' => $post->topic_id, 'status' => 'published'])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.posts.destroy', $post))->assertForbidden();

        $this->assertSame('Original', $post->fresh()->title);
    }

    public function test_regular_user_cannot_delete_a_topic(): void
    {
        $topic = Topic::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('admin.topics.destroy', $topic))->assertForbidden();
        $this->assertModelExists($topic);
    }

    public function test_public_routes_reject_write_methods(): void
    {
        $post = Post::factory()->create();

        $this->post('/')->assertStatus(405);
        $this->put(route('posts.show', $post))->assertStatus(405);
        $this->delete(route('posts.show', $post))->assertStatus(405);
        $this->post(route('topics.show', $post->topic))->assertStatus(405);
        $this->assertModelExists($post);
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'a@b.c', 'password' => 'x'])->assertNotFound();
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'secret-pass', 'is_admin' => true]);

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_admin_forms_are_protected_against_csrf(): void
    {
        // En los tests Laravel desactiva el CSRF; aquí lo forzamos para comprobar que de verdad protege.
        $this->app->bind(PreventRequestForgery::class, EnforcedCsrf::class);
        $admin = User::factory()->admin()->create();
        $topic = Topic::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.posts.store'), ['title' => 'Sin token', 'body' => '<p>x</p>', 'topic_id' => $topic->id, 'status' => 'published'])
            ->assertStatus(419);

        $this->post(route('admin.login.store'), ['email' => 'a@b.c', 'password' => 'x'])->assertStatus(419);
        $this->assertDatabaseMissing('posts', ['title' => 'Sin token']);
    }
}

class EnforcedCsrf extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
