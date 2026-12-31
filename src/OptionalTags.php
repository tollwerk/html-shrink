<?php

/**
 * Removes the tags that HTML does not need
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
 * Removes the tags that HTML does not need
 *
 * Follows the section on optional tags of the HTML standard, but keeps a tag if the place is unknown, at the end of a
 * fragment, and where only valid markup makes the tag optional.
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
final readonly class OptionalTags
{
    /**
     * Elements whose start tag makes the end tag in front of it optional
     *
     * The standard names form as well, but a browser ignores a form within a form. It also names elements such as
     * section and details for a paragraph, but text browsers do not know them and would not end its line.
     *
     * @var array<non-empty-string, list<non-empty-string>>
     */
    private const array FOLLOWERS = [
        'li' => ['li'],
        'dt' => ['dt', 'dd'],
        'dd' => ['dt', 'dd'],
        'p' => [
            'address', 'blockquote', 'div', 'dl', 'fieldset', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'menu', 'ol',
            'p', 'pre', 'ul',
        ],
        'rt' => ['rt', 'rp'],
        'rp' => ['rt', 'rp'],
        'option' => ['option', 'optgroup', 'hr'],
        'optgroup' => ['optgroup', 'hr'],
        'caption' => ['colgroup', 'col', 'thead', 'tbody', 'tfoot', 'tr'],
        'colgroup' => ['colgroup', 'thead', 'tbody', 'tfoot', 'tr'],
        'thead' => ['tbody', 'tfoot'],
        'tbody' => ['tbody', 'tfoot'],
        'tfoot' => [],
        'tr' => ['tr'],
        'td' => ['td', 'th'],
        'th' => ['td', 'th'],
    ];

    /**
     * Elements in which an end tag is optional; an empty name stands for the unknown element around a fragment
     *
     * As above, those that text browsers do not know are missing for a paragraph.
     *
     * @var array<non-empty-string, list<string>>
     */
    private const array PARENTS = [
        'li' => ['ul', 'ol', 'menu', ''],
        'dt' => ['dl', 'div', ''],
        'dd' => ['dl', 'div', ''],
        'p' => [
            'address', 'blockquote', 'caption', 'dd', 'div', 'dt', 'fieldset', 'form', 'li', 'td', 'th',
        ],
        'rt' => ['ruby'],
        'rp' => ['ruby'],
        'option' => ['select', 'optgroup', 'datalist'],
        'optgroup' => ['select'],
        'caption' => ['table'],
        'colgroup' => ['table'],
        'thead' => ['table', ''],
        'tbody' => ['table', ''],
        'tfoot' => ['table'],
        'tr' => ['thead', 'tbody', 'tfoot', ''],
        'td' => ['tr', ''],
        'th' => ['tr', ''],
    ];

    /**
     * Elements whose end tag is optional only in front of a sibling, not at the end of the parent
     *
     * @var list<non-empty-string>
     */
    private const array NEEDS_FOLLOWER = ['dt', 'thead'];

    /**
     * Constructor
     *
     * @param boolean $isDocumentEndRemovable Remove the end tags of head, body and html
     * @param boolean $isBodyStartRemovable   Remove the start tag of body
     */
    public function __construct(private bool $isDocumentEndRemovable, private bool $isBodyStartRemovable) {}

    /**
     * Remove the tags
     *
     * @param iterable<Place|null, Token> $tokens Tokens by their places
     *
     * @return Generator<integer, Token> Tokens
     */
    public function remove(iterable $tokens): Generator
    {
        $token = null;
        $place = null;
        $removed = '';
        // Without a doctype, the first tag tells a document from a fragment
        $hasBegun = false;
        foreach ($tokens as $nextPlace => $next) {
            if ($token instanceof Token) {
                $isRemovable = $hasBegun && $this->isRemovable($place, $token, $next, $removed);
                $hasBegun = $hasBegun || !$token->isBlank() && $token->type !== TokenType::Comment;
                $removed = $isRemovable && $token->type === TokenType::EndTag ? $token->name : '';
                if (!$isRemovable) {
                    yield $token;
                }
            }

            [$place, $token] = [$nextPlace, $next];
        }

        if (!($token instanceof Token) || $this->isRemovableEndOfDocument($token, null)) {
            return;
        }

        yield $token;
    }

    /**
     * Test for an optional tag
     *
     * @param Place|null $place   Place in front of it
     * @param Token      $token   Token
     * @param Token      $next    Token behind it
     * @param string     $removed Name of the end tag that was removed right in front of it, or an empty string
     *
     * @return boolean The tag is optional
     */
    private function isRemovable(?Place $place, Token $token, Token $next, string $removed): bool
    {
        if ($token->type === TokenType::EndTag) {
            return $this->isRemovableEndOfDocument($token, $next)
                || ($place instanceof Place && $place->name === $token->name && $this->isOptionalEnd($place, $next));
        }

        return $token->type === TokenType::StartTag && $token->attributes === [] && $place instanceof Place
            && $this->isOptionalStart($place, $token->name, $next, $removed);
    }

    /**
     * Test for an end tag of body or html that can go
     *
     * @param Token      $token Token
     * @param Token|null $next  Token behind it
     *
     * @return boolean It can go
     */
    private function isRemovableEndOfDocument(Token $token, ?Token $next): bool
    {
        return $this->isDocumentEndRemovable && $token->ends(['body', 'html'])
            && (!$next instanceof Token || $next->ends(['body', 'html']));
    }

    /**
     * Test for an optional start tag
     *
     * @param Place  $place   Place in front of it
     * @param string $name    Name of the element
     * @param Token  $next    Token behind it
     * @param string $removed Name of the end tag that was removed right in front of it, or an empty string
     *
     * @return boolean The start tag is optional
     */
    private function isOptionalStart(Place $place, string $name, Token $next, string $removed): bool
    {
        $isBeforeBody = \in_array($place->name, Nesting::BEFORE_BODY, true);

        return match ($name) {
            'html' => $place->name === Place::DOCUMENT && !$next->isComment() && !$next->isBlank(),
            'head' => $isBeforeBody && $place->name !== 'head'
                && ($next->type === TokenType::StartTag || $next->ends(['head']))
                && !$next->starts(['html', 'head']),
            'body' => $this->isBodyStartRemovable && $isBeforeBody
                && ($next->ends(['body', 'html']) || $this->isContentOfBody($next)),
            'colgroup' => $place->name === 'table' && $next->starts(['col']) && $removed !== 'colgroup',
            'tbody' => $place->name === 'table' && $next->starts(['tr'])
                && !\in_array($removed, ['thead', 'tbody', 'tfoot'], true),
            default => false,
        };
    }

    /**
     * Test for content that begins the body on its own
     *
     * @param Token $token Token
     *
     * @return boolean It begins the body
     */
    private function isContentOfBody(Token $token): bool
    {
        if ($token->type === TokenType::Text) {
            return $token->source[0] !== ' ';
        }

        return $token->type === TokenType::StartTag
            && !$token->starts([...Nesting::HEAD, 'html', 'head', 'body', 'frameset']);
    }

    /**
     * Test for an optional end tag
     *
     * @param Place $place Place within the element
     * @param Token $next  Token behind the end tag
     *
     * @return boolean The end tag is optional
     */
    private function isOptionalEnd(Place $place, Token $next): bool
    {
        $name = $place->name;
        if ($name === 'head') {
            return $this->isDocumentEndRemovable && ($next->starts(['body']) || $this->isContentOfBody($next));
        }

        $parent = $place->parent;
        if (!isset(self::FOLLOWERS[$name]) || !$parent instanceof Place) {
            return false;
        }

        $isKnown = \in_array($parent->name, self::PARENTS[$name], true)
            && ($parent->name !== 'div' || $name === 'p' || $parent->parent?->name === 'dl');
        // A line closes an option only within a select element
        $isKnown = $isKnown && ($name !== 'option' || $next->name !== 'hr' || $place->isWithin(['select']));
        if ($next->starts(self::FOLLOWERS[$name])) {
            return $isKnown || $name === 'p';
        }

        if ($name === 'p' && $next->starts(['table'])) {
            return $place->isStandards;
        }

        return $isKnown && $next->type === TokenType::EndTag && !\in_array($name, self::NEEDS_FOLLOWER, true)
            && $parent->closedBy($next->name) instanceof Place;
    }
}
