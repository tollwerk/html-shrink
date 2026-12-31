<?php

/**
 * Splits HTML into tags, comments and texts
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

use Generator;

/**
 * Splits HTML into tags, comments and texts, where a browser sees them
 *
 * Reads the markup once from start to end, without a tree and without an expression that can give up. The sources of
 * the tokens, one after the other, are the markup byte by byte, also for a fragment or invalid markup.
 *
 * @internal
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
final readonly class Tokenizer
{
    /**
     * Whitespace of HTML
     *
     * @var non-empty-string
     */
    public const string WHITESPACE = " \t\n\f\r";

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
     * Split a document or a fragment
     *
     * @param string $html Markup
     *
     * @return Generator<integer, Token> Tokens
     */
    public function tokenize(string $html): Generator
    {
        $length = \strlen($html);
        $preformatted = 0;
        $foreign = 0;
        for ($start = 0; $start < $length; $start = $end) {
            $token = $this->read($html, $start, $preformatted > 0, $foreign > 0);
            $end = $start + \strlen($token->source);
            yield $token;

            $isEmpty = $token->closesItself && ($foreign > 0 || \in_array($token->name, ['svg', 'math'], true));
            $preformatted = $this->depth(['pre'], $preformatted, $token);
            $foreign = $isEmpty ? $foreign : $this->depth(['svg', 'math'], $foreign, $token);
            if ($isEmpty || !$token->starts(self::RAW)) {
                continue;
            }

            $start = $end;
            $end = $token->name === 'script'
                ? $this->scriptEnd($html, $start)
                : $this->rawEnd($token->name, $html, $start);
            if ($end <= $start) {
                continue;
            }

            yield new Token(TokenType::RawText, substr($html, $start, $end - $start));
        }
    }

    /**
     * Read the tag, comment or text at an offset
     *
     * @param string  $html           Markup
     * @param integer $start          Offset
     * @param boolean $isPreformatted The offset is within a pre element
     * @param boolean $isForeign      The offset is within SVG or MathML
     *
     * @return Token Token
     */
    private function read(string $html, int $start, bool $isPreformatted, bool $isForeign): Token
    {
        $name = '';
        $attributes = [];
        $closesItself = false;
        if (!$this->isMarkup($html, $start)) {
            $type = TokenType::Text;
            $end = $start + 1 + strcspn($html, '<', $start + 1);
        } elseif (substr_compare($html, '<!--', $start, 4) === 0) {
            $type = TokenType::Comment;
            $end = $this->commentEnd($html, $start);
        } elseif ($isForeign && substr_compare($html, '<![CDATA[', $start, 9) === 0) {
            $type = TokenType::Declaration;
            $end = $this->endOf(']]>', $html, $start);
        } elseif (($name = $this->tagName($html, $start)) === '') {
            $type = TokenType::Declaration;
            $end = $this->endOf('>', $html, $start);
        } else {
            $type = $name[0] === '/' ? TokenType::EndTag : TokenType::StartTag;
            [$attributes, $closesItself, $end] = $this->attributes($html, $start + 1 + \strlen($name));
            $name = ltrim($name, '/');
        }

        $source = substr($html, $start, $end - $start);

        return new Token($type, $source, $name, $attributes, $closesItself, $isPreformatted, $isForeign);
    }

    /**
     * Count the open elements of a kind behind a token
     *
     * @param list<string> $names Names of the elements
     * @param integer      $depth Number in front of it
     * @param Token        $token Token
     *
     * @return integer Number
     */
    private function depth(array $names, int $depth, Token $token): int
    {
        if ($token->ends($names)) {
            return max(0, $depth - 1);
        }

        return $token->starts($names) ? $depth + 1 : $depth;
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
     * Read the attributes of a tag
     *
     * @param string  $html  Markup
     * @param integer $start Offset behind the name of the tag
     *
     * @return array{list<Attribute>|null, boolean, integer} Attributes, slash at the end and offset behind the tag;
     *                                                       null instead of the attributes for a tag that has no end or
     *                                                       a name that begins with "=", which would become a value
     */
    private function attributes(string $html, int $start): array
    {
        $length = \strlen($html);
        $attributes = [];
        $isRegular = true;
        $separator = strspn($html, self::WHITESPACE . '/', $start);
        $offset = $start + $separator;
        while ($offset < $length && $html[$offset] !== '>') {
            // A "=" in front of the name of an attribute belongs to the name
            $isName = $html[$offset] === '=' ? 1 : 0;
            $isRegular = $isRegular && $isName === 0;
            $size = $isName + strcspn($html, self::WHITESPACE . '/>=', $offset + $isName);
            $name = substr($html, $offset, $size);
            $offset += $size;
            $equals = $offset + strspn($html, self::WHITESPACE, $offset);
            if (substr($html, $equals, 1) === '=') {
                [$attributes[], $offset] = $this->attribute($name, $html, $equals + 1);
            } else {
                $attributes[] = new Attribute($name);
            }

            $separator = strspn($html, self::WHITESPACE . '/', $offset);
            $offset += $separator;
        }

        if ($offset >= $length) {
            return [null, false, $length];
        }

        return [$isRegular ? $attributes : null, $separator > 0 && $html[$offset - 1] === '/', $offset + 1];
    }

    /**
     * Read the value of an attribute
     *
     * @param string  $name  Name of the attribute
     * @param string  $html  Markup
     * @param integer $start Offset behind the equals sign
     *
     * @return array{Attribute, integer} Attribute and offset behind it
     */
    private function attribute(string $name, string $html, int $start): array
    {
        $start += strspn($html, self::WHITESPACE, $start);
        $quote = substr($html, $start, 1);
        if ($quote !== '"' && $quote !== "'") {
            $size = strcspn($html, self::WHITESPACE . '>', $start);

            return [new Attribute($name, substr($html, $start, $size)), $start + $size];
        }

        $end = strpos($html, $quote, $start + 1);
        if ($end === false) {
            return [new Attribute($name), \strlen($html)];
        }

        return [new Attribute($name, substr($html, $start + 1, $end - $start - 1), true), $end + 1];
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
}
