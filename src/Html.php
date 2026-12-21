<?php

/**
 * Shrinks HTML by the rules of HTML
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */

declare(strict_types=1);

namespace Jkphl\HtmlShrink;

/**
 * Shrinks HTML by the rules of HTML
 *
 * Runs of whitespace in a text become one space, as a browser shows them. Tags with their attributes and the elements
 * pre, textarea, script and style stay as they are, and so do non-breaking spaces, which are no whitespace in HTML.
 * Comments stay unless the constructor says otherwise. A text that shows its line breaks through the CSS property
 * white-space loses them.
 *
 * The markup is read once from start to end, without a tree and without an expression that can give up, so that
 * everything else comes out byte by byte, also from a fragment or from invalid markup.
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */
final readonly class Html implements Shrinker
{
    /**
     * Whitespace of HTML
     *
     * @var non-empty-string
     */
    private const string WHITESPACE = " \t\n\f\r";

    /**
     * Letters that start the name of an element
     *
     * @var non-empty-string
     */
    private const string LETTERS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * Elements whose content is text up to their end tag, so that nothing in it is a tag or a comment
     *
     * @var list<non-empty-string>
     */
    private const array RAW = ['script', 'style', 'textarea', 'title', 'iframe', 'noembed', 'noframes', 'xmp'];

    /**
     * Constructor
     *
     * Software that replaces comments later on, such as TYPO3 with the parts of a page it does not cache, needs these
     * comments. They stay as they are, with their whitespace.
     *
     * @param list<string>|null $keptComments Remove comments, except those whose content begins with one of these
     *                                        strings; null keeps all comments
     */
    public function __construct(private ?array $keptComments = null) {}

    /**
     * Shrink a document or a fragment
     *
     * @param string $html Markup
     *
     * @return string Markup
     */
    public function shrink(string $html): string
    {
        $length = \strlen($html);
        $shrunk = '';
        $preformatted = 0;
        $svg = 0;
        $previous = '';
        for ($start = 0; $start < $length; $start = $end) {
            $end = $this->tokenEnd($html, $start, $svg > 0);
            $token = substr($html, $start, $end - $start);
            if ($preformatted === 0 && $this->isRemovable($token, $previous)) {
                continue;
            }

            if ($this->isMarkup($token, 0)) {
                $preformatted = $this->depth('pre', $preformatted, $token);
                $svg = $this->depth('svg', $svg, $token);
            } elseif ($preformatted === 0) {
                $token = preg_replace('/[ \t\n\f\r]++/', ' ', $token) ?? $token;
                // The space in front of a removed comment stands for the one behind it as well
                $token = $token[0] === ' ' && str_ends_with($previous, ' ') ? substr($token, 1) : $token;
            }

            $shrunk .= $token;
            $previous = $token === '' ? $previous : $token;
        }

        return $shrunk;
    }

    /**
     * Find the end of the tag, comment or text at an offset
     *
     * An element whose content is text ends in front of its end tag. Within SVG it can close itself, as in "<title/>".
     *
     * @param string  $html  Markup
     * @param integer $start Offset
     * @param boolean $isSvg The offset is within SVG
     *
     * @return integer Offset behind it
     */
    private function tokenEnd(string $html, int $start, bool $isSvg): int
    {
        if (!$this->isMarkup($html, $start)) {
            return $start + 1 + strcspn($html, '<', $start + 1);
        }

        if (substr_compare($html, '<!--', $start, 4) === 0) {
            return $this->commentEnd($html, $start);
        }

        $name = $this->tagName($html, $start);
        if ($name === '') {
            return $this->endOf('>', $html, $start);
        }

        $end = $this->tagEnd($html, $start);

        if (!\in_array($name, self::RAW, true)
            || ($isSvg && substr($html, $end - 2, 2) === '/>')) {
            return $end;
        }

        return $name === 'script' ? $this->scriptEnd($html, $end) : $this->rawEnd($name, $html, $end);
    }

    /**
     * Test for a tag or a comment, as opposed to a text or a "<" within a text
     *
     * @param string  $html  Markup
     * @param integer $start Offset
     *
     * @return boolean It is a tag or a comment
     */
    private function isMarkup(string $html, int $start): bool
    {
        return $html[$start] === '<' && strspn($html, self::LETTERS . '/!?', $start + 1, 1) === 1;
    }

    /**
     * Read the name of a tag, in lower case and with the slash of an end tag
     *
     * @param string  $html  Markup
     * @param integer $start Offset of the tag
     *
     * @return string Name, or an empty string for everything else a browser reads up to the next ">"
     */
    private function tagName(string $html, int $start): string
    {
        $slash = $html[$start + 1] === '/' ? 1 : 0;
        if (strspn($html, self::LETTERS, $start + 1 + $slash, 1) === 0) {
            return '';
        }

        $length = $slash + strcspn($html, self::WHITESPACE . '/>', $start + 1 + $slash);

        return strtolower(substr($html, $start + 1, $length));
    }

    /**
     * Find the end of a comment, where a browser sees it: "-->", also in "<!-->", or "--!>"
     *
     * @param string  $html  Markup
     * @param integer $start Offset of the comment
     *
     * @return integer Offset behind the comment
     */
    private function commentEnd(string $html, int $start): int
    {
        for ($dashes = strpos($html, '--', $start + 2); $dashes !== false; $dashes = strpos($html, '--', $dashes + 1)) {
            if (substr($html, $dashes + 2, 1) === '>') {
                return $dashes + 3;
            }

            if ($dashes >= $start + 4 && substr($html, $dashes + 2, 2) === '!>') {
                return $dashes + 4;
            }
        }

        return \strlen($html);
    }

    /**
     * Find the end of a tag, past any ">" within the value of an attribute
     *
     * @param string  $html  Markup
     * @param integer $start Offset of the tag
     *
     * @return integer Offset behind the tag
     */
    private function tagEnd(string $html, int $start): int
    {
        $length = \strlen($html);
        $offset = $start + 2 + strcspn($html, self::WHITESPACE . '/>', $start + 2);
        while ($offset < $length) {
            // A "=" in front of the name of an attribute belongs to the name
            $offset += strspn($html, self::WHITESPACE . '/', $offset);
            $offset += strspn($html, '=', $offset, 1);
            $offset += strcspn($html, '=>', $offset);
            if (substr($html, $offset, 1) !== '=') {
                return min($length, $offset + 1);
            }

            $offset += 1 + strspn($html, self::WHITESPACE, $offset + 1);
            $quote = substr($html, $offset, 1);
            $offset = $quote === '"' || $quote === "'"
                ? $this->endOf($quote, $html, $offset + 1)
                : $offset + strcspn($html, self::WHITESPACE . '>', $offset);
        }

        return $length;
    }

    /**
     * Find the end of the content of an element whose content is text
     *
     * @param string  $name  Name of the element
     * @param string  $html  Markup
     * @param integer $start Offset of the content
     *
     * @return integer Offset of the end tag
     */
    private function rawEnd(string $name, string $html, int $start): int
    {
        $end = strpos($html, '</', $start);
        while ($end !== false && $this->tagName($html, $end) !== '/' . $name) {
            $end = strpos($html, '</', $end + 2);
        }

        return $end === false ? \strlen($html) : $end;
    }

    /**
     * Find the end of the content of a script
     *
     * Behind "<!--" in a script, a script tag and its end tag are text up to "-->", as old embedded scripts write them.
     *
     * @param string  $html  Markup
     * @param integer $start Offset of the content
     *
     * @return integer Offset of the end tag
     */
    private function scriptEnd(string $html, int $start): int
    {
        $marks = '~<!--|-->|</?script(?=[ \t\n\f\r/>])~i';
        $isComment = false;
        $isNested = false;
        while (preg_match($marks, $html, $matches, PREG_OFFSET_CAPTURE, $start) === 1) {
            [$mark, $position] = $matches[0];
            if ($mark === '<!--' || $mark === '-->') {
                $isComment = $mark === '<!--';
                $isNested = $isNested && $isComment;
            } elseif ($mark[1] !== '/') {
                $isNested = $isComment;
            } elseif ($isNested) {
                $isNested = false;
            } else {
                return $position;
            }

            // The dashes of "<!--" can end the comment as well, as in "<!-->"
            $start = $position + 2;
        }

        return \strlen($html);
    }

    /**
     * Find the end of the next occurrence of a string
     *
     * @param string  $needle String
     * @param string  $html   Markup
     * @param integer $start  Offset to search from
     *
     * @return integer Offset behind the string, or the end of the markup without one
     */
    private function endOf(string $needle, string $html, int $start): int
    {
        $position = strpos($html, $needle, $start);

        return $position === false ? \strlen($html) : $position + \strlen($needle);
    }

    /**
     * Count the open elements of a name behind a tag or a comment
     *
     * @param string  $name  Name
     * @param integer $depth Number in front of it
     * @param string  $token Tag or comment
     *
     * @return integer Number
     */
    private function depth(string $name, int $depth, string $token): int
    {
        if (preg_match('~^</' . $name . '(?![^\s/>])~i', $token) === 1) {
            return max(0, $depth - 1);
        }

        $closesItself = $name === 'svg' && str_ends_with($token, '/>');

        return !$closesItself && preg_match('~^<' . $name . '(?![^\s/>])~i', $token) === 1 ? $depth + 1 : $depth;
    }

    /**
     * Test for a comment to remove
     *
     * A comment that separates a "<" or the beginning of a character reference from the text behind it stays, because
     * both would become a tag or a character without it.
     *
     * @param string $token    Tag, comment or text
     * @param string $previous Tag, comment or text in front of it
     *
     * @return boolean It is a comment to remove
     */
    private function isRemovable(string $token, string $previous): bool
    {
        if ($this->keptComments === null || preg_match('/^<!--(?:-?|.*--!?)>$/s', $token) !== 1) {
            return false;
        }

        if (preg_match('/(?:<|&[#a-z0-9]*+)$/i', $previous) === 1) {
            return false;
        }

        return !array_any(
            $this->keptComments,
            static fn(string $beginning): bool => str_starts_with(substr($token, 4), $beginning),
        );
    }
}
