<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\Topic;
use App\Support\PostImages;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\Process;

/**
 * Genera la versión pública y estática de la web (HTML, CSS, JS, imágenes) y la sube
 * al repositorio de GitHub Pages. El panel de administración nunca se exporta.
 */
class PublishStaticSiteCommand extends Command
{
    protected $signature = 'pingui:publicar
        {--destino= : Carpeta del repositorio de GitHub Pages (por defecto ../Aprende_con_Pingui_Dev_V2)}
        {--base=/Aprende_con_Pingui_Dev_V2 : Ruta donde vive la web en GitHub Pages ("" si usas dominio propio)}
        {--sin-subir : Solo genera los archivos, sin hacer commit ni push}
        {--mensaje= : Mensaje del commit}';

    protected $description = 'Exporta la web pública a HTML estático y la publica en GitHub Pages';

    /** Raíz ficticia con la que se generan las URLs antes de convertirlas a la ruta final. */
    private const ROOT = 'https://pingui.export';

    /** Rama protegida de GitHub Pages: solo recibe cambios mediante PR. */
    private const MAIN_BRANCH = 'main';

    private string $out;

    private string $base;

    private Filesystem $files;

    public function handle(Filesystem $files): int
    {
        $this->files = $files;
        $this->out = rtrim($this->option('destino') ?: dirname(base_path()).DIRECTORY_SEPARATOR.'Aprende_con_Pingui_Dev_V2', '\\/');
        $this->base = rtrim((string) $this->option('base'), '/');

        if (! is_file(public_path('build/manifest.json'))) {
            $this->error('Falta public/build. Ejecuta antes: npm run build');

            return self::FAILURE;
        }
        if (is_file(public_path('hot'))) {
            $this->error('Está corriendo "npm run dev". Detenlo y ejecuta "npm run build" antes de publicar.');

            return self::FAILURE;
        }

        if (! $this->option('sin-subir') && ! $this->syncWithGitHub()) {
            return self::FAILURE;
        }

        $this->prepareEnvironment();
        $this->cleanDestination();

        $this->info('Generando páginas…');
        $pages = $this->exportPages();
        $images = $this->copyAssets();
        $this->writeSearchIndex();
        $this->files->put($this->out.'/.nojekyll', '');
        if (! is_file($this->out.'/README.md')) {
            $this->files->put($this->out.'/README.md', "# Aprende con Pingui Dev\n\nVersión pública generada automáticamente con `php artisan pingui:publicar`.\n");
        }

        if ($leaks = $this->findSecrets()) {
            $this->error('Se detuvo la publicación: aparecen datos privados en '.implode(', ', $leaks));

            return self::FAILURE;
        }

        $this->info("✓ {$pages} páginas y {$images} imágenes en {$this->out}");

        return $this->option('sin-subir') ? self::SUCCESS : $this->pushToGitHub();
    }

    private function prepareEnvironment(): void
    {
        config(['session.driver' => 'array', 'pingui.per_page' => 1000]);
        URL::forceRootUrl(self::ROOT);
        URL::forceScheme('https');

        // Cientos de peticiones internas seguidas: sin límite de velocidad durante la exportación.
        app()->bind(ThrottleRequests::class, fn () => new class
        {
            public function handle(Request $request, Closure $next, mixed ...$args): mixed
            {
                return $next($request);
            }
        });
    }

    /**
     * Vacía la carpeta de destino, conservando lo que se mantiene a mano en el repo de GitHub Pages:
     * el historial de Git (.git), la CI (.github) y el README.
     */
    private function cleanDestination(): void
    {
        $this->files->ensureDirectoryExists($this->out);
        foreach (array_diff(scandir($this->out), ['.', '..', '.git', '.github', 'README.md']) as $entry) {
            $path = $this->out.DIRECTORY_SEPARATOR.$entry;
            is_dir($path) ? $this->files->deleteDirectory($path) : $this->files->delete($path);
        }
    }

    private function exportPages(): int
    {
        $targets = ['/' => 'index.html', '/buscar' => 'buscar/index.html'];

        foreach (Topic::roots()->with('children')->get() as $topic) {
            $targets["/temas/{$topic->slug}"] = "temas/{$topic->slug}/index.html";
            foreach ($topic->children as $sub) {
                $targets["/temas/{$topic->slug}?sub={$sub->slug}"] = "temas/{$topic->slug}/{$sub->slug}/index.html";
            }
        }
        foreach (Post::published()->pluck('slug') as $slug) {
            $targets["/aprende/{$slug}"] = "aprende/{$slug}/index.html";
        }

        $bar = $this->output->createProgressBar(count($targets) + 1);
        foreach ($targets as $uri => $file) {
            $this->writePage($file, $this->render($uri, 200));
            $bar->advance();
        }
        // GitHub Pages muestra 404.html para cualquier dirección que no exista: el iglú.
        $this->writePage('404.html', $this->render('/esta-pagina-no-existe-'.uniqid(), 404));
        $bar->finish();
        $this->newLine();

        return count($targets) + 1;
    }

    private function render(string $uri, int $expected): string
    {
        $kernel = app(HttpKernel::class);
        $request = Request::create(self::ROOT.$uri, 'GET');
        $response = $kernel->handle($request);
        $kernel->terminate($request, $response);

        if ($response->getStatusCode() !== $expected) {
            throw new \RuntimeException("{$uri} devolvió {$response->getStatusCode()} (se esperaba {$expected})");
        }

        return $this->transform((string) $response->getContent());
    }

    /**
     * Ajusta el HTML generado por Laravel para que funcione como sitio estático bajo $this->base.
     */
    private function transform(string $html): string
    {
        $root = preg_quote(self::ROOT, '#');
        $b = $this->base;

        // Script de depuración que algunas herramientas inyectan en local.
        $html = preg_replace('#<script id="browser-logger-active">.*?</script>#s', '', $html);

        // Buscadores de tema → página de búsqueda estática filtrada por ese tema.
        $html = preg_replace(
            '#<form method="GET" action="'.$root.'/temas/([a-z0-9-]+)" role="search"([^>]*)>#',
            '<form method="GET" action="'.self::ROOT.'/buscar" role="search"$2><input type="hidden" name="tema" value="$1">',
            $html,
        );

        // Todas las URLs internas: rutas "bonitas" de carpetas que GitHub Pages sabe servir.
        $html = preg_replace_callback('#'.$root.'(/[^"\'\s<>]*)?#', function (array $m) use ($b): string {
            $url = html_entity_decode($m[1] ?? '/', ENT_QUOTES | ENT_HTML5);
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $fragment = parse_url($url, PHP_URL_FRAGMENT);

            if (preg_match('#^/temas/([a-z0-9-]+)$#', $path, $t) && isset($query['sub'])) {
                $path = "/temas/{$t[1]}/{$query['sub']}/";
                unset($query['sub']);
            } elseif (preg_match('#^/(aprende|temas)/[a-z0-9-]+$#', $path) || $path === '/buscar') {
                $path .= '/';
            }

            $final = $b.$path.($query ? '?'.http_build_query($query) : '').($fragment ? '#'.$fragment : '');

            return htmlspecialchars($final, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
        }, $html);

        // Imágenes de las lecciones (se guardan como "/storage/posts/…").
        $html = str_replace(['src="/storage/', 'href="/storage/'], ['src="'.$b.'/storage/', 'href="'.$b.'/storage/'], $html);

        // Marca de sitio estático + política de seguridad (GitHub Pages no permite cabeceras propias).
        $meta = '<meta name="pingui-static" content="'.e($b).'">'
            .'<meta http-equiv="Content-Security-Policy" content="default-src \'self\'; script-src \'self\'; style-src \'self\'; img-src \'self\' https: data:; font-src \'self\'; connect-src \'self\'; object-src \'none\'; base-uri \'self\'; form-action \'self\'">'
            .'<meta name="referrer" content="strict-origin-when-cross-origin">';

        return preg_replace('#<head>#', '<head>'.$meta, $html, 1);
    }

    private function writePage(string $relative, string $html): void
    {
        $path = $this->out.'/'.$relative;
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $html);
    }

    private function copyAssets(): int
    {
        $this->files->copyDirectory(public_path('build'), $this->out.'/build');
        $this->files->copyDirectory(public_path('images'), $this->out.'/images');
        if (is_dir(public_path('devicons'))) {
            $this->files->copyDirectory(public_path('devicons'), $this->out.'/devicons');
        }
        foreach (['favicon.png', 'favicon.ico', 'robots.txt'] as $file) {
            if (is_file(public_path($file))) {
                $this->files->copy(public_path($file), $this->out.'/'.$file);
            }
        }

        // Las fuentes se referencian como url(/build/…): hay que añadir la ruta base.
        foreach ($this->files->glob($this->out.'/build/assets/*.css') as $css) {
            $this->files->put($css, str_replace('url(/build/', 'url('.$this->base.'/build/', $this->files->get($css)));
        }

        // Solo las imágenes que usan las lecciones publicadas (nunca las de borradores).
        $copied = 0;
        foreach (Post::published()->pluck('body') as $body) {
            foreach (PostImages::pathsIn($body) as $path) {
                $source = storage_path('app/public/'.$path);
                if (is_file($source)) {
                    $this->files->ensureDirectoryExists(dirname($this->out.'/storage/'.$path));
                    $this->files->copy($source, $this->out.'/storage/'.$path);
                    $copied++;
                }
            }
        }

        return $copied;
    }

    private function writeSearchIndex(): void
    {
        $index = Post::published()->with('topic.parent')->latest('published_at')->get()->map(fn (Post $post) => [
            'url' => $this->base.'/aprende/'.$post->slug.'/',
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'text' => mb_substr((string) $post->body_text, 0, 5000),
            'topic' => $post->topic->slug,
            'topicName' => $post->topic->name,
            'root' => ($post->topic->parent ?? $post->topic)->slug,
            'rootName' => ($post->topic->parent ?? $post->topic)->name,
            'date' => $post->published_at->translatedFormat('j M Y'),
            'minutes' => $post->reading_minutes,
        ])->values();

        $this->files->put($this->out.'/search-index.json', json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Última barrera: si algún valor privado del .env aparece en los archivos, no se publica nada.
     *
     * @return list<string>
     */
    private function findSecrets(): array
    {
        $secrets = array_filter([
            config('app.key'),
            config('database.connections.pgsql.password'),
            config('mail.mailers.smtp.password'),
        ], fn ($value) => is_string($value) && strlen($value) >= 8);

        $leaks = [];
        foreach ($this->files->allFiles($this->out) as $file) {
            if (str_starts_with($file->getRelativePathname(), '.git') || ! in_array($file->getExtension(), ['html', 'json', 'js', 'css', 'txt', 'md'], true)) {
                continue;
            }
            $content = $this->files->get($file->getPathname());
            foreach ($secrets as $secret) {
                if (str_contains($content, $secret)) {
                    $leaks[] = $file->getRelativePathname();
                }
            }
            if (preg_match('#(href|action|src)="[^"]*/admin(/|")#', $content)) {
                $leaks[] = $file->getRelativePathname().' (enlace al panel)';
            }
        }

        return array_values(array_unique($leaks));
    }

    /**
     * Deja el repositorio de destino en main y al día con GitHub antes de generar nada,
     * para que la rama de la publicación salga de la versión más reciente y no choque al unirse.
     */
    private function syncWithGitHub(): bool
    {
        if (! is_dir($this->out.'/.git')) {
            $this->error("{$this->out} no es un repositorio de Git. Clónalo primero (git clone …).");

            return false;
        }

        foreach ([['git', 'switch', self::MAIN_BRANCH], ['git', 'pull', '--ff-only', 'origin', self::MAIN_BRANCH]] as $command) {
            if (! $this->runInDestination($command)) {
                $this->error('No se pudo actualizar '.self::MAIN_BRANCH." en {$this->out}. Revisa ese repositorio (cambios sin guardar o historial distinto al de GitHub).");

                return false;
            }
        }

        return true;
    }

    /**
     * main está protegida: la publicación viaja en una rama propia y entra por un PR
     * que GitHub une solo (auto-merge) cuando la CI da ✅. Al unirse, GitHub Pages la publica.
     */
    private function pushToGitHub(): int
    {
        $this->runInDestination(['git', 'add', '-A']);
        if (trim($this->process(['git', 'status', '--porcelain'])->getOutput()) === '') {
            $this->info('No hay cambios que publicar: la web ya está al día.');

            return self::SUCCESS;
        }

        $message = $this->option('mensaje') ?: 'Publicación '.now()->format('Y-m-d H:i');
        $branch = 'publicacion/'.now()->format('Y-m-d-His');

        $steps = [
            ['git', 'switch', '-c', $branch],
            ['git', 'commit', '-m', $message],
            ['git', 'push', '-u', 'origin', $branch],
            ['gh', 'pr', 'create', '--base', self::MAIN_BRANCH, '--head', $branch, '--title', $message,
                '--body', 'Publicación generada con `php artisan pingui:publicar`. Se une sola cuando la CI da ✅.'],
            ['gh', 'pr', 'merge', $branch, '--auto', '--merge', '--delete-branch'],
        ];
        foreach ($steps as $command) {
            if (! $this->runInDestination($command)) {
                $this->runInDestination(['git', 'switch', self::MAIN_BRANCH]);

                return self::FAILURE;
            }
        }

        $this->runInDestination(['git', 'switch', self::MAIN_BRANCH]);
        $this->info("✓ PR abierto desde {$branch}. Cuando la CI dé ✅ se une solo y GitHub Pages lo publica en 1 o 2 minutos.");

        return self::SUCCESS;
    }

    /**
     * Ejecuta un comando en el repositorio de destino; si falla, muestra el error y devuelve false.
     *
     * @param  list<string>  $command
     */
    private function runInDestination(array $command): bool
    {
        $process = $this->process($command);
        if ($process->isSuccessful()) {
            return true;
        }

        $this->error(implode(' ', array_slice($command, 0, 3)).' falló: '.trim($process->getErrorOutput() ?: $process->getOutput()));

        return false;
    }

    /**
     * @param  list<string>  $command
     */
    private function process(array $command): Process
    {
        return tap(new Process($command, $this->out), fn (Process $process) => $process->setTimeout(300)->run());
    }
}
