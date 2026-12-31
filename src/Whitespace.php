<?php

/**
 * Shrinks the whitespace of texts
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
 * Shrinks the whitespace of texts
 *
 * Runs of whitespace become one space. The space goes where a browser never shows it: in the head, at the edges of the
 * body and in a select element. It stays next to a comment, whose place other software may fill later on, and at the
 * edges of a fragment. On request, it goes next to the tags of blocks as well.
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
final readonly class Whitespace
{
    /**
     * Parts of a select element
     *
     * @var list<non-empty-string>
     */
    private const array SELECT = ['select', 'optgroup', 'option', 'hr'];

    /**
     * Elements that every browser shows on lines of their own or as parts of a table
     *
     * Elements such as section, figure, details and form are missing: Text browsers show them in the line, so a space
     * stays between two of them or next to a text. So are dialog, because it is out of the flow, and br, because style
     * sheets hide it.
     *
     * @var list<non-empty-string>
     */
    private const array BLOCKS = [
        'address', 'blockquote', 'body', 'caption', 'center', 'col', 'colgroup', 'dd', 'dir', 'div', 'dl', 'dt',
        'fieldset', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'legend', 'li', 'listing', 'menu', 'ol', 'optgroup',
        'option', 'p', 'pre', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'ul', 'xmp',
    ];

    /**
     * Constructor
     *
     * @param boolean $isBlockSpaceRemovable Remove the whitespace next to the tags of blocks
     */
    public function __construct(private bool $isBlockSpaceRemovable) {}

    /**
     * Shrink the whitespace
     *
     * @param iterable<Place|null, Token> $tokens Tokens by their places
     *
     * @return Generator<Place|null, Token> Tokens by their places
     */
    public function shrink(iterable $tokens): Generator
    {
        $before = null;
        $previous = null;
        $place = null;
        $isBehindBlock = false;
        foreach ($tokens as $nextPlace => $next) {
            $isBlock = $this->isBlock($nextPlace, $next);
            if ($previous instanceof Token) {
                yield from $this->shrinkText($place, $previous, $before, $next, $isBehindBlock, $isBlock);
                $isBehindBlock = $this->isBlock($place, $previous);
            }

            $before = $previous;
            [$place, $previous] = [$nextPlace, $next];
        }

        if (!($previous instanceof Token)) {
            return;
        }

        yield from $this->shrinkText($place, $previous, $before, null, $isBehindBlock, false);
    }

    /**
     * Test for the tag of a block next to which whitespace can go
     *
     * At an unknown place, a browser may ignore the tag, and the space separates two words.
     *
     * @param Place|null $place Place
     * @param Token      $token Token
     *
     * @return boolean It is the tag of a block
     */
    private function isBlock(?Place $place, Token $token): bool
    {
        return $this->isBlockSpaceRemovable && $place instanceof Place && !$place->isForeign
            && ($token->starts(self::BLOCKS) || $token->ends(self::BLOCKS));
    }

    /**
     * Shrink the whitespace of a token, if it is a text
     *
     * @param Place|null $place    Place
     * @param Token      $token    Token
     * @param Token|null $previous Token in front of it
     * @param Token|null $next     Token behind it
     * @param boolean    $isBehind The token in front of it is the tag of a block
     * @param boolean    $isBefore The token behind it is the tag of a block
     *
     * @return Generator<Place|null, Token> Token by its place, or nothing
     */
    private function shrinkText(
        ?Place $place,
        Token $token,
        ?Token $previous,
        ?Token $next,
        bool $isBehind,
        bool $isBefore,
    ): Generator {
        if ($token->type !== TokenType::Text || $token->isPreformatted) {
            yield $place => $token;

            return;
        }

        $source = preg_replace('/[ \t\n\f\r]++/', ' ', $token->source) ?? $token->source;
        if ($source === ' ') {
            $isBetween = $isBehind || $isBefore;
            $source = $this->isInvisible($place, $previous, $next, $isBetween) ? '' : $source;
        } else {
            $source = $isBehind || $this->isBeginning($place, $previous) ? ltrim($source, ' ') : $source;
            $source = $isBefore || $this->isEnd($place, $next) ? rtrim($source, ' ') : $source;
        }

        if ($source === '') {
            return;
        }

        yield $place => $token->withSource($source);
    }

    /**
     * Test for whitespace between two tokens that a browser does not show
     *
     * @param Place|null $place    Place
     * @param Token|null $previous Token in front of it
     * @param Token|null $next     Token behind it
     * @param boolean    $isBlock  One of them is the tag of a block
     *
     * @return boolean It is not visible
     */
    private function isInvisible(?Place $place, ?Token $previous, ?Token $next, bool $isBlock): bool
    {
        if ($place?->name === Place::DOCUMENT) {
            return true;
        }

        if ($previous?->ends(['body', 'html']) === true && !$next instanceof Token) {
            return true;
        }

        if (!$previous instanceof Token || !$next instanceof Token || $previous->isComment() || $next->isComment()) {
            return false;
        }

        return $isBlock || \in_array($place?->name, ['html', 'head'], true)
            || (\in_array($place?->name, ['select', 'optgroup'], true)
                && \in_array($previous->name, self::SELECT, true) && \in_array($next->name, self::SELECT, true))
            || $this->isBeginning($place, $previous)
            || $this->isEnd($place, $next);
    }

    /**
     * Test for the beginning of the body or of an option
     *
     * @param Place|null $place    Place
     * @param Token|null $previous Token in front of it
     *
     * @return boolean It is the beginning
     */
    private function isBeginning(?Place $place, ?Token $previous): bool
    {
        return ($previous?->starts(['body']) === true && $place?->name === 'body')
            || ($previous?->starts(['option']) === true && $this->isOption($place));
    }

    /**
     * Test for the end of the body or of an option
     *
     * @param Place|null $place Place
     * @param Token|null $next  Token behind it
     *
     * @return boolean It is the end
     */
    private function isEnd(?Place $place, ?Token $next): bool
    {
        if ($next?->ends(['body', 'html']) === true) {
            return true;
        }

        return $this->isOption($place)
            && ($next?->ends(['option', 'optgroup', 'select']) === true
                || $next?->starts(['option', 'optgroup', 'hr']) === true);
    }

    /**
     * Test for an option of a select element
     *
     * @param Place|null $place Place
     *
     * @return boolean The place is within an option
     */
    private function isOption(?Place $place): bool
    {
        return $place?->name === 'option' && $place->isWithin(['select']);
    }
}
