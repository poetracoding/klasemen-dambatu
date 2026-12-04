<?php

namespace App\Support;

use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class BeritaMarkup implements NodeRendererInterface
{
    public static function toHtml(string $text): string
    {
        static $converter;

        if ($converter === null) {
            $converter = new CommonMarkConverter([
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 15,
                'renderer' => ['soft_break' => "<br>\n"],
            ]);
            $renderer = new self;
            $environment = $converter->getEnvironment();
            $environment->addExtension(new StrikethroughExtension());
            $environment->addRenderer(Link::class, $renderer, 10);
            $environment->addRenderer(Image::class, $renderer, 10);
        }

        return (string) $converter->convert($text);
    }

    public static function sanitizeHtml(string $html): string
    {
        static $sanitizer;

        if ($sanitizer === null) {
            $config = (new HtmlSanitizerConfig())
                ->defaultAction(HtmlSanitizerAction::Block)
                ->allowElement('a', ['href'])
                ->allowElement('div', ['style', 'class'])
                ->allowElement('ol', ['start', 'style'])
                ->allowElement('img', ['src', 'alt', 'width', 'height', 'style', 'data-align', 'data-proportion'])
                ->allowElement('td', ['colspan', 'rowspan', 'style'])
                ->allowElement('th', ['colspan', 'rowspan', 'scope', 'style'])
                ->allowLinkSchemes(['http', 'https'])
                ->allowRelativeLinks()
                ->allowMediaSchemes(['https'])
                ->allowRelativeMedias()
                ->forceAttribute('img', 'loading', 'lazy')
                ->withAttributeSanitizer(new BeritaStyleSanitizer)
                ->withMaxInputLength(240000);

            foreach (['p', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ul', 'li',
                'blockquote', 'pre', 'code', 'sub', 'sup', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'hr', 'br'] as $element) {
                $config = $config->allowElement($element, ['style']);
            }
            foreach (['script', 'style', 'iframe', 'svg', 'math', 'template'] as $element) {
                $config = $config->dropElement($element);
            }

            $sanitizer = new HtmlSanitizer($config);
        }

        return $sanitizer->sanitize($html);
    }

    public static function formatHorizontalRules(string $safeHtml): string
    {
        $segments = preg_split('~(<(?:pre|code)\b[^>]*>.*?</(?:pre|code)>)~is', $safeHtml, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($segments === false) {
            return $safeHtml;
        }

        foreach ($segments as $index => $segment) {
            if ($index % 2 === 1) {
                continue;
            }

            $segment = preg_replace('~<(p|div)\b[^>]*>\s*-{3,}\s*</\1>~i', '<hr>', $segment) ?? $segment;
            $segment = preg_replace('~(<p\b[^>]*>)\s*-{3,}\s*(?:<br\s*/?>\s*)+~i', '<hr>$1', $segment) ?? $segment;
            $segment = preg_replace('~(?:<br\s*/?>\s*)+-{3,}\s*</p>~i', '</p><hr>', $segment) ?? $segment;
            $segment = preg_replace('~(?:<br\s*/?>\s*)+-{3,}(?:\s*<br\s*/?>)+~i', '</p><hr><p>', $segment) ?? $segment;
            $segment = preg_replace('~<p\b[^>]*>\s*</p>~i', '', $segment) ?? $segment;
            $segments[$index] = $segment;
        }

        return implode('', $segments);
    }

    public static function hasContent(string $safeHtml): bool
    {
        return self::plainText($safeHtml) !== '' || preg_match('~<img\b[^>]*\bsrc="[^"]+"~i', $safeHtml) === 1;
    }

    public static function plainText(string $html): string
    {
        $separated = preg_replace('~</(?:p|div|li|h[1-6]|blockquote|pre|td|th|figcaption)>|<br\s*/?>~i', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($separated), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string|HtmlElement
    {
        $label = $childRenderer->renderNodes($node->children());
        if (!$node instanceof Link) {
            return $label;
        }

        $url = $node->getUrl();
        $internal = str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\');
        $web = filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);

        return ($internal || $web) ? new HtmlElement('a', ['href' => $url], $label) : $label;
    }
}
