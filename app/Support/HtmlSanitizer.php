<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Lista blanca estricta para el HTML que produce el editor del administrador.
 * Todo lo que no esté aquí (script, iframe, on*, style, javascript:, data:, svg...) se elimina.
 */
final class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public const ALLOWED_CLASSES = [
        'ta-left', 'ta-center', 'ta-right', 'ta-justify',
        'img-left', 'img-right', 'img-center', 'img-s', 'img-m', 'img-l', 'img-full',
    ];

    public static function clean(string $html): string
    {
        return trim(self::purifier()->purify($html));
    }

    public static function toPlainText(string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<\/(p|h[1-6]|li|pre|blockquote|td|th)>/i', "$0\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[ \t]+/', ' ', preg_replace("/\n{3,}/", "\n\n", $text)));
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier) {
            return self::$purifier;
        }

        $cachePath = storage_path('framework/cache/htmlpurifier');
        if (! is_dir($cachePath)) {
            @mkdir($cachePath, 0755, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.SerializerPath', $cachePath);
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.DefinitionID', 'pingui-editor');
        $config->set('HTML.DefinitionRev', 4);
        $config->set('HTML.Allowed', implode(',', [
            'h2[class]', 'h3[class]', 'h4[class]', 'p[class]', 'br', 'hr',
            'strong', 'b', 'em', 'i', 'u', 's', 'mark', 'code', 'sub', 'sup',
            'a[href|title]', 'ul', 'ol[start]', 'li', 'blockquote', 'pre',
            'img[src|alt|title|width|height|class]',
            'table', 'thead', 'tbody', 'tr', 'th[colspan|rowspan]', 'td[colspan|rowspan]',
        ]));
        $config->set('Attr.AllowedClasses', self::ALLOWED_CLASSES);
        $config->set('CSS.AllowedProperties', []);           // nada de style=""
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);
        $config->set('HTML.Nofollow', true);
        $config->set('AutoFormat.RemoveEmpty', true);
        $config->set('AutoFormat.RemoveEmpty.RemoveNbsp', false);
        $config->set('Attr.EnableID', false);

        if ($def = $config->maybeGetRawHTMLDefinition()) {
            $def->addElement('mark', 'Inline', 'Inline', 'Common');
        }

        return self::$purifier = new HTMLPurifier($config);
    }
}
