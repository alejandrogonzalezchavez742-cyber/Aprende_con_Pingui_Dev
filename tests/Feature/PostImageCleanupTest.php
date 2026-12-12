<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostImageCleanupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    /** Sube una imagen como lo hace el editor y devuelve [url, ruta en disco]. */
    private function upload(): array
    {
        $url = $this->actingAs($this->admin)
            ->postJson(route('admin.images.store'), ['image' => UploadedFile::fake()->image('foto.png', 300, 200)])
            ->assertCreated()
            ->json('url');

        return [$url, str($url)->after('/storage/')->toString()];
    }

    public function test_uploaded_image_url_is_relative(): void
    {
        [$url] = $this->upload();

        $this->assertMatchesRegularExpression('#^/storage/posts/\d{4}/\d{2}/[A-Za-z0-9]{40}\.png$#', $url);
    }

    public function test_deleting_a_post_deletes_its_images(): void
    {
        [$url, $path] = $this->upload();
        $post = Post::factory()->create(['body' => '<p>Hola</p><img src="'.$url.'" alt="x">']);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->admin)->delete(route('admin.posts.destroy', $post))->assertRedirect();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_an_image_while_editing_deletes_it(): void
    {
        [$keepUrl, $keep] = $this->upload();
        [$dropUrl, $drop] = $this->upload();
        $post = Post::factory()->create(['body' => '<img src="'.$keepUrl.'" alt="a"><img src="'.$dropUrl.'" alt="b"><p>texto</p>']);

        $this->actingAs($this->admin)->put(route('admin.posts.update', $post), [
            'title' => $post->title, 'slug' => $post->slug, 'topic_id' => $post->topic_id, 'status' => 'published',
            'body' => '<img src="'.$keepUrl.'" alt="a"><p>texto</p>',
        ])->assertRedirect();

        Storage::disk('public')->assertExists($keep);
        Storage::disk('public')->assertMissing($drop);
    }

    public function test_image_used_by_another_post_is_kept(): void
    {
        [$url, $path] = $this->upload();
        $a = Post::factory()->create(['body' => '<img src="'.$url.'" alt="x">']);
        Post::factory()->create(['body' => '<p>también</p><img src="'.$url.'" alt="x">']);

        $a->delete();

        Storage::disk('public')->assertExists($path);
    }

    public function test_external_images_and_foreign_paths_are_never_deleted(): void
    {
        Storage::disk('public')->put('avatar.png', 'x');
        Storage::disk('public')->put('posts/2026/12/notes.txt', 'x');
        $post = Post::factory()->create(['body' => '<img src="https://ejemplo.com/storage/posts/2026/12/'.str_repeat('a', 40).'.png" alt="e">'
            .'<img src="/storage/../avatar.png" alt="t"><img src="/storage/posts/2026/12/notes.txt" alt="t">']);

        $post->delete();

        Storage::disk('public')->assertExists('avatar.png');
        Storage::disk('public')->assertExists('posts/2026/12/notes.txt');
    }

    public function test_orphan_command_removes_only_old_unused_images(): void
    {
        [$usedUrl, $used] = $this->upload();
        [, $orphan] = $this->upload();
        [, $recent] = $this->upload();
        Post::factory()->create(['body' => '<img src="'.$usedUrl.'" alt="x">']);
        touch(Storage::disk('public')->path($used), now()->subDays(2)->getTimestamp());
        touch(Storage::disk('public')->path($orphan), now()->subDays(2)->getTimestamp());

        $this->artisan('pingui:limpiar-imagenes')->assertSuccessful();

        Storage::disk('public')->assertExists($used);
        Storage::disk('public')->assertMissing($orphan);
        Storage::disk('public')->assertExists($recent); // pudo subirse hace un momento y aún no se guardó
    }

    public function test_image_layout_classes_survive_sanitizing_but_others_do_not(): void
    {
        $clean = HtmlSanitizer::clean('<img src="/storage/posts/a.png" alt="a" class="img-left img-m"><p>texto al lado</p><img src="/x.png" alt="b" class="fixed inset-0 img-right">');

        $this->assertStringContainsString('class="img-left img-m"', $clean);
        $this->assertStringContainsString('class="img-right"', $clean);
        $this->assertStringNotContainsString('inset-0', $clean);
        $this->assertStringContainsString('texto al lado', $clean);
    }

    public function test_floating_image_is_rendered_on_the_public_page(): void
    {
        $post = Post::factory()->create(['body' => '<img src="/storage/posts/a.png" alt="pingu" class="img-right img-s"><p>El texto rodea la imagen.</p>']);

        $this->get(route('posts.show', $post))->assertOk()->assertSee('class="img-right img-s"', false);
    }
}
