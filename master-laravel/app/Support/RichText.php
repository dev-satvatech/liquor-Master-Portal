<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Text with the formatting of the portal's text editor: headings, bold, italic,
 * underline, strikethrough, lists, quotes and links.
 */
class RichText
{
    /** Longest HTML accepted, in bytes. The database column holds more. */
    public const MAX_BYTES = 60000;

    /** What browsers and pasted text use, and the element that is stored for it. */
    private const SAME_AS = ['b' => 'strong', 'i' => 'em', 'strike' => 's', 'del' => 's', 'div' => 'p', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'];

    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Keeps only the allowed elements, without attributes such as style and onclick.
     * Clean HTML can be shown and sent to client websites. Cleaning it again changes nothing.
     */
    public static function clean(string $html): string
    {
        // Before the sanitizer, so nothing this makes is left unchecked.
        $html = preg_replace_callback('~<(/?)('.implode('|', array_keys(self::SAME_AS)).')(?=[\s/>])~i', fn (array $tag): string => "<{$tag[1]}".self::SAME_AS[strtolower($tag[2])], $html);

        $html = trim(self::sanitizer()->sanitize($html));
        // A link that was refused has no address left.
        $html = preg_replace('~<a>(.*?)</a>~s', '$1', $html);
        $html = preg_replace('~<p>\s*</p>~', '', $html);

        return self::toText($html) === '' ? '' : $html;
    }

    /**
     * Plain text with line breaks, for clean HTML.
     */
    public static function toText(string $html): string
    {
        $text = preg_replace('/\s+/', ' ', $html);
        $text = preg_replace(['~<br\s*/?>~', '~<li>\s*(<p>)?~', '~</(p|h2|h3|blockquote|ul|ol)>~', '~<(p|h2|h3|blockquote|ul|ol)>~', '~</li>~'], ["\n", "\n- ", "\n\n", "\n", ''], $text);
        $text = str_replace("\u{A0}", ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));

        return trim(preg_replace(['/ *\n */', '/\n{3,}/', '/\n+(?=\n- )/'], ["\n", "\n\n", ''], $text));
    }

    /**
     * Clean HTML that looks like the plain text: an empty line starts a new paragraph.
     */
    public static function fromText(string $text): string
    {
        $paragraphs = preg_split('/\R\h*\R\s*/', trim($text), flags: PREG_SPLIT_NO_EMPTY);

        return self::clean(implode('', array_map(fn (string $paragraph): string => '<p>'.preg_replace('/\R/', '<br>', e($paragraph)).'</p>', $paragraphs)));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return self::$sanitizer ??= new HtmlSanitizer(self::config());
    }

    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowElement('a', ['href'])
            ->withMaxInputLength(-1);

        foreach (['h2', 'h3', 'p', 'br', 'strong', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote'] as $element) {
            $config = $config->allowElement($element);
        }

        // Dropped with their contents. Of any other element only the tags are removed.
        foreach (['script', 'style', 'title', 'head', 'template', 'noscript', 'iframe', 'object', 'embed', 'svg', 'math', 'textarea', 'select', 'button'] as $element) {
            $config = $config->dropElement($element);
        }

        return $config;
    }
}
