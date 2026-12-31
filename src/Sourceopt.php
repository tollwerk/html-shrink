<?php

/**
 * Shrinks HTML as the TYPO3 extension sourceopt does
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */

declare(strict_types=1);

namespace Tollwerk\HtmlShrink;

/**
 * Shrinks HTML as the TYPO3 extension sourceopt does
 *
 * Repeats sourceopt 5.2.1 with formatHtml = 1 and its other options off, character by character, so that a website that
 * leaves sourceopt behind keeps its texts as they look: line breaks in a text vanish without a space, runs of
 * whitespace become one space, non-breaking spaces among them, and a space precedes a comment or an element that keeps
 * its whitespace, right after a tag. Void elements with attributes lose their closing slash. Where the expression for
 * tags gives up, for example at a "<" within an attribute, the page keeps its line breaks, as with sourceopt. Use Html
 * for a website without that past.
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
final readonly class Sourceopt implements Shrinker
{
    /**
     * Void elements with attributes and a closing slash
     *
     * @var non-empty-string
     */
    private const string CLOSED_VOID = '/<((?:area|base|br|col|embed|hr|img|input|link|meta|param|source|track|wbr)'
        . '\s[^>]+?)\s*\\\\?\/>/';

    /**
     * Comments and elements that keep their whitespace
     *
     * @var non-empty-string
     */
    private const string PROTECTED = '/(<!--.*?-->|<[ \n\r]*pre[^>]*>.*?<[ \n\r]*\/pre[^>]*>'
        . '|<[ \n\r]*textarea[^>]*>.*?<[ \n\r]*\/textarea[^>]*>|<[ \n\r]*style[^>]*>.*?<[ \n\r]*\/style[^>]*>'
        . '|<[ \n\r]*script[^>]*>.*?<[ \n\r]*\/script[^>]*>)/is';

    /**
     * Tags
     *
     * @var non-empty-string
     */
    private const string TAG = '/(<(?:[^<>]+(?:"[^"]*"|\'[^\']*\')?)+>)/';

    /**
     * Shrink a document or a fragment
     *
     * @param string $html Markup
     *
     * @return string Markup
     */
    public function shrink(string $html): string
    {
        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $html = preg_replace(self::CLOSED_VOID, '<$1>', $html) ?? $html;
        $parts = preg_split(self::PROTECTED, $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $html;
        }

        // Every second part is protected, and sourceopt puts a line break in front of it
        $marked = [];
        foreach ($parts as $index => $part) {
            $marked[] = ($index % 2) === 0 ? $part . "\n" : $part;
        }

        $html = $this->compress($marked) ?? implode('', $marked);

        return preg_replace('/\s+$/m', '', $html) ?? $html;
    }

    /**
     * Compress the parts of markup, except every second one, which is protected
     *
     * @param list<string> $parts Parts
     *
     * @return string|null Markup, or null if the expression for tags gives up
     */
    private function compress(array $parts): ?string
    {
        $compressed = '';
        foreach ($parts as $index => $part) {
            if (($index % 2) === 1) {
                $compressed .= $part;
                continue;
            }

            $nodes = preg_split(self::TAG, $part, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            if ($nodes === false) {
                return null;
            }

            $compressed .= implode('', array_map($this->compressNode(...), $nodes));
        }

        return $compressed;
    }

    /**
     * Remove the line breaks of a tag or a text, and reduce runs of whitespace to one space
     *
     * @param string $node Tag or text
     *
     * @return string Tag or text
     */
    private function compressNode(string $node): string
    {
        if (trim($node) === '') {
            return ' ';
        }

        $node = str_replace("\n", '', $node);

        return preg_replace('/\s\s+/u', ' ', $node) ?? $node;
    }
}
