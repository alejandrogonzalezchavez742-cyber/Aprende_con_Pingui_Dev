<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublishStaticSiteTest extends TestCase
{
    use RefreshDatabase;

    private string $out;

    /** @var list<string> */
    private array $createdImages = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('Ejecuta "npm run build" para probar la exportación.');
        }
        $this->out = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pingui-export-'.Str::random(8);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->out);
        foreach ($this->createdImages as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function image(): string
    {
        $path = 'posts/2026/12/'.Str::random(40).'.png';
        $file = storage_path('app/public/'.$path);
        (new Filesystem)->ensureDirectoryExists(dirname($file));
        file_put_contents($file, 'png');
        $this->createdImages[] = $file;

        return $path;
    }

    private function export(): void
    {
        $this->artisan('pingui:publicar', ['--sin-subir' => true, '--destino' => $this->out, '--base' => '/demo'])->assertSuccessful();
    }

    private function read(string $relative): string
    {
        return file_get_contents($this->out.'/'.$relative);
    }

    public function test_it_exports_the_public_site_as_static_html(): void
    {
        $root = Topic::factory()->create(['slug' => 'git']);
        $sub = Topic::factory()->childOf($root)->create(['slug' => 'git-ramas']);
        Post::factory()->for($sub)->create(['slug' => 'ramas', 'title' => 'Ramas en Git']);

        $this->export();

        foreach (['index.html', '404.html', 'buscar/index.html', 'temas/git/index.html', 'temas/git/git-ramas/index.html', 'aprende/ramas/index.html', 'search-index.json', '.nojekyll', 'favicon.png'] as $file) {
            $this->assertFileExists($this->out.'/'.$file);
        }
        $this->assertStringContainsString('Este iglú se vino abajo', $this->read('404.html'));
        $this->assertStringContainsString('href="/demo/aprende/ramas/"', $this->read('temas/git/index.html'));
        $this->assertStringContainsString('href="/demo/temas/git/git-ramas/"', $this->read('temas/git/index.html'));
        $this->assertStringContainsString('<meta name="pingui-static" content="/demo">', $this->read('index.html'));
    }

    public function test_links_never_point_to_the_export_host_or_the_admin_panel(): void
    {
        Post::factory()->create();

        $this->export();

        foreach (['index.html', 'buscar/index.html', '404.html'] as $page) {
            $html = $this->read($page);
            $this->assertStringNotContainsString('pingui.export', $html);
            $this->assertDoesNotMatchRegularExpression('#(href|action)="[^"]*/admin#', $html);
        }
    }

    public function test_drafts_and_their_images_are_not_published(): void
    {
        $public = $this->image();
        $secret = $this->image();
        Post::factory()->create(['slug' => 'publicada', 'body' => '<p>Hola</p><img src="/storage/'.$public.'" alt="a">']);
        Post::factory()->draft()->create(['slug' => 'borrador', 'title' => 'Borrador secreto', 'body' => '<img src="/storage/'.$secret.'" alt="b">']);

        $this->export();

        $this->assertFileExists($this->out.'/storage/'.$public);
        $this->assertFileDoesNotExist($this->out.'/storage/'.$secret);
        $this->assertFileDoesNotExist($this->out.'/aprende/borrador/index.html');
        $this->assertStringNotContainsString('Borrador secreto', $this->read('search-index.json'));
        $this->assertStringContainsString('src="/demo/storage/'.$public.'"', $this->read('aprende/publicada/index.html'));
    }

    public function test_topic_search_forms_point_to_the_static_search_page(): void
    {
        Post::factory()->for(Topic::factory()->create(['slug' => 'redis']))->create();

        $this->export();

        $this->assertStringContainsString('action="/demo/buscar/" role="search"', $this->read('temas/redis/index.html'));
        $this->assertStringContainsString('<input type="hidden" name="tema" value="redis">', $this->read('temas/redis/index.html'));
    }

    public function test_search_index_lists_published_lessons(): void
    {
        $topic = Topic::factory()->create(['slug' => 'css', 'name' => 'CSS']);
        Post::factory()->for($topic)->create(['slug' => 'flexbox', 'title' => 'Flexbox fácil']);

        $this->export();

        $index = json_decode($this->read('search-index.json'), true);
        $this->assertSame('Flexbox fácil', $index[0]['title']);
        $this->assertSame('/demo/aprende/flexbox/', $index[0]['url']);
        $this->assertSame('css', $index[0]['root']);
    }

    public function test_publishing_to_a_folder_that_is_not_a_git_repository_fails_without_touching_it(): void
    {
        mkdir($this->out.'/aprende/leccion', 0777, true);
        file_put_contents($this->out.'/aprende/leccion/index.html', 'actual');

        $this->artisan('pingui:publicar', ['--destino' => $this->out, '--base' => '/demo'])->assertFailed();

        $this->assertFileExists($this->out.'/aprende/leccion/index.html');
    }

    public function test_previous_export_files_are_removed_but_git_history_and_ci_are_kept(): void
    {
        mkdir($this->out.'/.git', 0777, true);
        file_put_contents($this->out.'/.git/HEAD', 'ref: refs/heads/main');
        mkdir($this->out.'/.github/workflows', 0777, true);
        file_put_contents($this->out.'/.github/workflows/verificar-pr.yml', 'name: CI');
        file_put_contents($this->out.'/README.md', '# README propio');
        mkdir($this->out.'/aprende/leccion-borrada', 0777, true);
        file_put_contents($this->out.'/aprende/leccion-borrada/index.html', 'vieja');

        $this->export();

        $this->assertFileExists($this->out.'/.git/HEAD');
        $this->assertFileExists($this->out.'/.github/workflows/verificar-pr.yml');
        $this->assertSame('# README propio', $this->read('README.md'));
        $this->assertFileDoesNotExist($this->out.'/aprende/leccion-borrada/index.html');
    }
}
