<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Contenido de ejemplo. El administrador se crea aparte con: php artisan pingui:admin correo@ejemplo.com
     */
    public function run(): void
    {
        $tree = [
            ['JavaScript', '🟨', 'El lenguaje de la web, desde cero hasta asincronía.', ['Fundamentos', 'El DOM', 'Asincronía']],
            ['PHP y Laravel', '🐘', 'Backend moderno con PHP y el framework Laravel.', ['Fundamentos de PHP', 'Laravel']],
            ['Git', '🌿', 'Control de versiones sin miedo.', []],
            ['HTML y CSS', '🎨', 'Estructura y estilo de cualquier página.', ['HTML', 'CSS Grid y Flexbox']],
        ];

        $subs = [];
        foreach ($tree as $pos => [$name, $icon, $desc, $children]) {
            $topic = Topic::create(['name' => $name, 'slug' => Str::slug($name), 'icon' => $icon, 'description' => $desc, 'position' => $pos]);
            $subs[$name] = $topic;
            foreach ($children as $i => $child) {
                $subs[$child] = Topic::create(['parent_id' => $topic->id, 'name' => $child, 'slug' => Str::slug($name.' '.$child), 'position' => $i]);
            }
        }

        $lessons = [
            ['Fundamentos', 'Variables: let, const y por qué olvidar var', '<p>En JavaScript moderno declaramos variables con <code>let</code> y <code>const</code>. La regla de oro: <strong>usa <code>const</code> por defecto</strong> y cambia a <code>let</code> solo si vas a reasignar.</p><h2>const</h2><pre><code>const nombre = "Pingui";\nnombre = "Otro"; // TypeError</code></pre><h2>let</h2><p>Tiene alcance de bloque: solo existe dentro de las llaves donde se declara.</p><pre><code>for (let i = 0; i &lt; 3; i++) {\n  console.log(i);\n}</code></pre><blockquote>Un pingüino ordenado declara cada variable justo donde la necesita.</blockquote>'],
            ['Fundamentos', 'Funciones flecha en 5 minutos', '<p>Las funciones flecha son una forma corta de escribir funciones.</p><pre><code>const doble = (n) =&gt; n * 2;</code></pre><ul><li>No tienen su propio <code>this</code>.</li><li>Si el cuerpo es una sola expresión, el <code>return</code> es implícito.</li></ul>'],
            ['El DOM', 'Seleccionar elementos con querySelector', '<p><code>document.querySelector</code> devuelve el primer elemento que coincide con un selector CSS.</p><pre><code>const boton = document.querySelector(".comprar");</code></pre><p>Para obtener todos, usa <code>querySelectorAll</code>.</p>'],
            ['Asincronía', 'Promesas y async/await sin dolor', '<p>Una <mark>promesa</mark> representa un valor que llegará en el futuro.</p><pre><code>async function cargar() {\n  const res = await fetch("/api/pinguinos");\n  return res.json();\n}</code></pre><table><tbody><tr><th>Estado</th><th>Significado</th></tr><tr><td>pending</td><td>Esperando</td></tr><tr><td>fulfilled</td><td>Resuelta</td></tr><tr><td>rejected</td><td>Falló</td></tr></tbody></table>'],
            ['Fundamentos de PHP', 'Tu primer script en PHP', '<p>PHP se ejecuta en el servidor. Un archivo mínimo:</p><pre><code>&lt;?php\necho "Hola, pingüino";</code></pre>'],
            ['Laravel', 'Rutas y controladores en Laravel', '<p>Las rutas viven en <code>routes/web.php</code>.</p><pre><code>Route::get("/temas/{topic}", [TopicController::class, "show"]);</code></pre><p class="ta-center"><em>El route model binding busca el modelo por ti.</em></p>'],
            ['Git', 'Los 6 comandos de Git que usarás cada día', '<ol><li><code>git status</code></li><li><code>git add</code></li><li><code>git commit -m "mensaje"</code></li><li><code>git pull</code></li><li><code>git push</code></li><li><code>git switch -c rama</code></li></ol>'],
            ['CSS Grid y Flexbox', 'Flexbox o Grid: ¿cuál uso?', '<p><strong>Flexbox</strong> para una dimensión (fila o columna). <strong>Grid</strong> para dos dimensiones.</p><pre><code>.galeria {\n  display: grid;\n  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));\n}</code></pre>'],
            ['HTML', 'HTML semántico: header, main, article', '<p>Usar la etiqueta correcta ayuda a lectores de pantalla y buscadores.</p><ul><li><code>&lt;header&gt;</code>: cabecera</li><li><code>&lt;main&gt;</code>: contenido principal</li><li><code>&lt;article&gt;</code>: contenido independiente</li></ul>'],
        ];

        foreach ($lessons as $i => [$where, $title, $body]) {
            Post::create([
                'topic_id' => $subs[$where]->id,
                'title' => $title,
                'slug' => Str::slug($title),
                'body' => str_replace('\n', "\n", $body),
                'published_at' => now()->subDays(count($lessons) - $i),
            ]);
        }
    }
}
