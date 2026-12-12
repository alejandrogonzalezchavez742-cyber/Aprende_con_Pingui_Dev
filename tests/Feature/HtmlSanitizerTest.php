<?php

namespace Tests\Feature;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    /**
     * Vectores XSS clásicos: ninguno debe sobrevivir.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function attacks(): array
    {
        return [
            'script' => ['<script>alert(1)</script>', '<script'],
            'img onerror' => ['<img src=x onerror=alert(1)>', 'onerror'],
            'svg onload' => ['<svg onload=alert(1)></svg>', '<svg'],
            'javascript: link' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
            'javascript: entidades' => ['<a href="&#106;avascript:alert(1)">x</a>', 'avascript'],
            'data: uri' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', 'data:'],
            'iframe' => ['<iframe src="https://evil.test"></iframe>', '<iframe'],
            'object' => ['<object data="x.swf"></object>', '<object'],
            'style attr' => ['<p style="background:url(javascript:alert(1))">x</p>', 'style='],
            'style tag' => ['<style>body{display:none}</style>', '<style'],
            'form' => ['<form action="https://evil.test"><input name="p"></form>', '<form'],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.test">', '<meta'],
            'base' => ['<base href="https://evil.test/">', '<base'],
            'clase arbitraria' => ['<p class="fixed inset-0 z-50">x</p>', 'inset-0'],
            'id' => ['<p id="contenido">x</p>', 'id='],
            'img javascript src' => ['<img src="javascript:alert(1)">', 'javascript:'],
            'mayúsculas' => ['<ScRiPt>alert(1)</sCrIpT>', 'alert(1)</'],
        ];
    }

    #[DataProvider('attacks')]
    public function test_it_strips_xss_vectors(string $html, string $forbidden): void
    {
        $this->assertStringNotContainsStringIgnoringCase($forbidden, HtmlSanitizer::clean($html));
    }

    public function test_it_keeps_the_editor_formatting(): void
    {
        $html = '<h2 class="ta-center">Título</h2><p><strong>n</strong> <em>c</em> <u>s</u> <s>t</s> <mark>r</mark> <code>x</code></p>'
            .'<ul><li><p>uno</p></li></ul><ol><li><p>dos</p></li></ol><blockquote><p>cita</p></blockquote>'
            .'<pre><code>let a = 1;</code></pre><hr><table><tbody><tr><th>A</th></tr><tr><td>1</td></tr></tbody></table>'
            .'<p><img src="https://ejemplo.com/a.png" alt="pingu"></p>';

        $clean = HtmlSanitizer::clean($html);

        foreach (['<h2 class="ta-center">', '<strong>', '<em>', '<u>', '<s>', '<mark>', '<code>', '<ul>', '<ol>', '<blockquote>', '<pre>', '<hr', '<table>', '<th>', '<td>', 'alt="pingu"'] as $tag) {
            $this->assertStringContainsString($tag, $clean);
        }
    }

    public function test_links_open_safely(): void
    {
        $clean = HtmlSanitizer::clean('<a href="https://laravel.com">docs</a>');

        $this->assertStringContainsString('href="https://laravel.com"', $clean);
        $this->assertStringContainsString('target="_blank"', $clean);
        $this->assertStringContainsString('noopener', $clean);
        $this->assertStringContainsString('noreferrer', $clean);
        $this->assertStringContainsString('nofollow', $clean);
    }

    public function test_plain_text_extraction_for_search(): void
    {
        $this->assertSame("Hola\nmundo & más", HtmlSanitizer::toPlainText('<h2>Hola</h2><p>mundo &amp; <b>más</b></p>'));
    }
}
