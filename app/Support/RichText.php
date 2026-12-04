<?php

namespace App\Support;

use App\Support\RichText\TextAlignSanitizer;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML written in the dashboard's rich-text editor. Everything is passed through an allowlist
 * sanitizer when saved and again when rendered: only formatting tags survive, links are limited
 * to http(s)/mailto and open with rel="noopener noreferrer nofollow".
 */
final class RichText
{
    private const BLOCKS = ['p', 'h2', 'h3', 'h4', 'blockquote', 'li'];

    private const INLINE = ['br', 'strong', 'b', 'em', 'i', 'u', 's', 'code'];

    private const STRUCTURE = ['ul', 'pre', 'hr', 'table', 'thead', 'tbody', 'tr'];

    /** Wrappers (e.g. pasted from Word or a web page) whose tag is removed but whose text is kept. Anything else unknown is dropped with its content. */
    private const UNWRAPPED = ['div', 'span', 'font', 'section', 'article', 'main', 'header', 'footer', 'aside', 'center', 'small', 'big',
        'sub', 'sup', 'mark', 'abbr', 'cite', 'q', 'del', 'ins', 'kbd', 'samp', 'var', 'time', 'label', 'caption', 'figure', 'figcaption',
        'dl', 'dt', 'dd', 'h1', 'h5', 'h6', 'address', 'details', 'summary', 'nobr'];

    private static ?HtmlSanitizer $sanitizer = null;

    /** Safe HTML, or '' when there is no visible text. */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }
        $clean = trim(self::sanitizer()->sanitize($html));

        return self::toText($clean) === '' && ! str_contains($clean, '<hr') ? '' : $clean;
    }

    /** Plain text of rich content (meta tags, previews, length checks). */
    public static function toText(?string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/li|/h\d|/tr|/blockquote)[^>]*>#i', '$0 ', (string) $html)), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Legacy plain text / Markdown → rich HTML. With $lines every line becomes a bullet. */
    public static function fromLegacy(?string $text, bool $lines = false): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        if ($lines) {
            $items = collect(preg_split('/\R/', $text))->map(fn ($l) => trim(ltrim(trim($l), '-*• ')))->filter();

            return self::sanitize('<ul>'.$items->map(fn ($l) => '<li><p>'.e($l).'</p></li>')->implode('').'</ul>');
        }

        return self::sanitize(Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Drop)
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks(false)
            ->withMaxInputLength(200_000)
            ->allowElement('a', ['href', 'title'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank')
            ->allowElement('ol', ['start'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->withAttributeSanitizer(new TextAlignSanitizer);
        foreach (self::BLOCKS as $element) {
            $config = $config->allowElement($element, ['style']);
        }
        foreach ([...self::INLINE, ...self::STRUCTURE] as $element) {
            $config = $config->allowElement($element);
        }
        foreach (self::UNWRAPPED as $element) {
            $config = $config->blockElement($element);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
