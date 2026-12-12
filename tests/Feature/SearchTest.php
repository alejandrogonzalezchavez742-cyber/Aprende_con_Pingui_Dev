<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_finds_by_title_and_body(): void
    {
        Post::factory()->create(['title' => 'Introducción a Docker']);
        Post::factory()->create(['title' => 'Otra cosa', 'body' => '<p>Usamos contenedores de docker aquí</p>']);
        Post::factory()->create(['title' => 'Nada que ver']);

        $this->get(route('search', ['q' => 'docker']))
            ->assertOk()
            ->assertSee('Introducción a Docker')
            ->assertSee('Otra cosa')
            ->assertDontSee('Nada que ver')
            ->assertSee('2 resultados');
    }

    public function test_search_never_returns_drafts(): void
    {
        Post::factory()->draft()->create(['title' => 'Secreto Docker']);

        $this->get(route('search', ['q' => 'docker']))->assertDontSee('Secreto Docker');
    }

    public function test_search_does_not_search_inside_html_tags(): void
    {
        Post::factory()->create(['title' => 'Uno', 'body' => '<p><strong>texto</strong></p>']);

        $this->get(route('search', ['q' => 'strong']))->assertDontSee('Uno');
    }

    public function test_like_wildcards_are_treated_literally(): void
    {
        Post::factory()->create(['title' => 'Cien por cien']);
        Post::factory()->create(['title' => 'Descuento 50% hoy']);

        $this->get(route('search', ['q' => '%']))->assertSee('Descuento 50% hoy')->assertDontSee('Cien por cien');
        $this->get(route('search', ['q' => '_']))->assertDontSee('Cien por cien');
    }

    public function test_sql_injection_attempt_is_harmless(): void
    {
        Post::factory()->create(['title' => 'Visible']);

        $this->get(route('search', ['q' => "' OR 1=1 --"]))->assertOk()->assertDontSee('Visible');
        $this->get(route('search', ['q' => "'; DROP TABLE posts; --"]))->assertOk();
        $this->assertDatabaseCount('posts', 1);
    }

    public function test_search_term_is_escaped_in_the_page(): void
    {
        $this->get(route('search', ['q' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_overly_long_search_is_rejected(): void
    {
        $this->get(route('search', ['q' => str_repeat('a', 500)]))->assertSessionHasErrors('q');
    }

    public function test_topic_search_is_limited_to_the_topic_and_its_subtopics(): void
    {
        $js = Topic::factory()->create();
        $async = Topic::factory()->childOf($js)->create();
        $php = Topic::factory()->create();
        Post::factory()->for($js)->create(['title' => 'Funciones en JS']);
        Post::factory()->for($async)->create(['title' => 'Funciones asíncronas']);
        Post::factory()->for($php)->create(['title' => 'Funciones en PHP']);

        $this->get(route('topics.show', ['topic' => $js, 'q' => 'funciones']))
            ->assertSee('Funciones en JS')
            ->assertSee('Funciones asíncronas')
            ->assertDontSee('Funciones en PHP');

        $this->get(route('topics.show', ['topic' => $js, 'q' => 'funciones', 'sub' => $async->slug]))
            ->assertSee('Funciones asíncronas')
            ->assertDontSee('Funciones en JS');
    }
}
