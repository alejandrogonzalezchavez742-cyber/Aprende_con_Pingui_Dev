<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_url_shows_the_falling_igloo(): void
    {
        $this->get('/esta-pagina-no-existe')
            ->assertNotFound()
            ->assertSee('Este iglú se vino abajo')
            ->assertSee('class="igloo fall"', false)
            ->assertSee('data-igloo-rebuild', false);
    }

    public function test_igloo_is_built_from_ice_blocks(): void
    {
        $html = $this->get('/nada')->getContent();

        $this->assertSame(25, substr_count($html, 'class="ib"'));
    }

    public function test_unknown_post_and_topic_use_the_igloo_page(): void
    {
        $this->get('/aprende/no-existe')->assertNotFound()->assertSee('iglú');
        $this->get('/temas/no-existe')->assertNotFound()->assertSee('iglú');
    }
}
