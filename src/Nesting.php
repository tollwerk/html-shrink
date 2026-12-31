<?php

/**
 * Follows the open elements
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
 * Follows the open elements
 *
 * Knows the elements a browser opens and closes on its own in regular markup. At the first markup beyond that, such as
 * an end tag that does not fit, the place gets unknown for the rest, because a browser moves elements then.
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
final class Nesting
{
    /**
     * Elements without content
     *
     * @var list<non-empty-string>
     */
    public const array VOID = [
        'area', 'base', 'basefont', 'bgsound', 'br', 'col', 'embed', 'frame', 'hr', 'img', 'input', 'keygen', 'link',
        'meta', 'param', 'source', 'track', 'wbr',
    ];

    /**
     * Elements that a browser puts into the head as long as there is no body
     *
     * @var list<non-empty-string>
     */
    public const array HEAD = [
        'base', 'basefont', 'bgsound', 'link', 'meta', 'noframes', 'noscript', 'script', 'style', 'template', 'title',
    ];

    /**
     * Places in front of the body
     *
     * @var list<non-empty-string>
     */
    public const array BEFORE_BODY = [Place::DOCUMENT, 'html', 'head'];

    /**
     * Elements that a browser moves out of SVG and MathML
     *
     * @var list<non-empty-string>
     */
    public const array BREAKOUT = [
        'b', 'big', 'blockquote', 'body', 'br', 'center', 'code', 'dd', 'div', 'dl', 'dt', 'em', 'embed', 'font', 'h1',
        'h2', 'h3', 'h4', 'h5', 'h6', 'head', 'hr', 'i', 'img', 'li', 'listing', 'menu', 'meta', 'nobr', 'ol', 'p',
        'pre', 'ruby', 's', 'small', 'span', 'strike', 'strong', 'sub', 'sup', 'table', 'tt', 'u', 'ul', 'var',
    ];

    /**
     * Number of open elements beyond which browsers no longer nest
     *
     * @var positive-int
     */
    private const int MAXIMUM_DEPTH = 500;

    /**
     * Elements whose start tag closes a paragraph
     *
     * @var list<non-empty-string>
     */
    private const array CLOSES_PARAGRAPH = [
        'address', 'article', 'aside', 'blockquote', 'center', 'dd', 'details', 'dialog', 'dir', 'div', 'dl', 'dt',
        'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hgroup',
        'hr', 'li', 'listing', 'main', 'menu', 'nav', 'ol', 'p', 'pre', 'search', 'section', 'summary', 'table', 'ul',
        'xmp',
    ];

    /**
     * Elements that their own start tag closes, or the start tag of a sibling
     *
     * @var array<non-empty-string, list<list<non-empty-string>>>
     */
    private const array CLOSES_SIBLINGS = [
        'li' => [['li']],
        'dt' => [['dt', 'dd']],
        'dd' => [['dt', 'dd']],
        'option' => [['option']],
        'optgroup' => [['option'], ['optgroup']],
        'hr' => [['option'], ['optgroup']],
        'rb' => [['rb', 'rp', 'rt']],
        'rp' => [['rb', 'rp', 'rt']],
        'rt' => [['rb', 'rp', 'rt']],
        'rtc' => [['rb', 'rp', 'rt'], ['rtc']],
    ];

    /**
     * Elements beyond which a start tag closes nothing
     *
     * @var list<non-empty-string>
     */
    private const array BOUNDARIES = [
        'applet', 'button', 'caption', 'desc', 'foreignobject', 'marquee', 'object', 'select', 'table', 'td',
        'template', 'th', 'title',
    ];

    /**
     * Further elements beyond which the start tag of a sibling closes nothing
     *
     * @var list<non-empty-string>
     */
    private const array SIBLING_BOUNDARIES = [
        ...self::BOUNDARIES, 'datalist', 'dl', 'menu', 'ol', 'optgroup', 'ruby', 'rtc', 'ul',
    ];

    /**
     * Elements a start tag of a part of a table closes, and the elements it can be in
     *
     * @var array<non-empty-string, array{list<non-empty-string>, list<string>}>
     */
    private const array TABLE_PARTS = [
        'td' => [['td', 'th', 'caption', 'colgroup'], ['tr', 'thead', 'tbody', 'tfoot', 'table']],
        'th' => [['td', 'th', 'caption', 'colgroup'], ['tr', 'thead', 'tbody', 'tfoot', 'table']],
        'tr' => [['td', 'th', 'tr', 'caption', 'colgroup'], ['thead', 'tbody', 'tfoot', 'table']],
        'thead' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'], ['table']],
        'tbody' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'], ['table']],
        'tfoot' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'], ['table']],
        'caption' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'], ['table']],
        'colgroup' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'], ['table']],
        'col' => [['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption'], ['colgroup', 'table']],
    ];

    /**
     * Elements in which a browser accepts neither texts nor other elements than parts of a table
     *
     * @var list<non-empty-string>
     */
    private const array TABLE = ['table', 'thead', 'tbody', 'tfoot', 'tr', 'colgroup'];

    /**
     * Further elements of HTML that have no place in SVG and MathML
     *
     * @var list<non-empty-string>
     */
    private const array NOT_FOREIGN = [
        'caption', 'colgroup', 'html', 'optgroup', 'option', 'rp', 'rt', 'select', 'tbody', 'td', 'tfoot', 'th',
        'thead', 'tr',
    ];

    /**
     * Headings
     *
     * @var list<non-empty-string>
     */
    private const array HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    /**
     * The head of the document has begun
     *
     * @var boolean
     */
    private bool $hasHead = false;

    /**
     * Follow the tokens of a document or a fragment
     *
     * @param iterable<Token> $tokens Tokens
     *
     * @return Generator<Place|null, Token> Tokens by the place in front of them, or null for an unknown place
     */
    public function follow(iterable $tokens): Generator
    {
        $place = null;
        $leading = [];
        foreach ($tokens as $token) {
            if ($leading !== null && !$this->isDoctype($token) && ($token->isBlank() || $token->isComment())) {
                $leading[] = $token;

                continue;
            }

            if ($leading !== null) {
                $place = $this->begin($token);
                yield from $this->at($place, $leading);
                $leading = null;
            }

            $next = $place instanceof Place ? $this->enter($place, $token) : null;
            yield ($next instanceof Place ? $place : null) => $token;
            $place = $next;
        }

        yield from $this->at(new Place(), $leading ?? []);
    }

    /**
     * Give several tokens the same place
     *
     * @param Place       $place  Place
     * @param list<Token> $tokens Tokens
     *
     * @return Generator<Place, Token> Tokens by the place
     */
    private function at(Place $place, array $tokens): Generator
    {
        foreach ($tokens as $token) {
            yield $place => $token;
        }
    }

    /**
     * Test for a doctype
     *
     * @param Token $token Token
     *
     * @return boolean It is a doctype
     */
    private function isDoctype(Token $token): bool
    {
        return $token->type === TokenType::Declaration && strncasecmp($token->source, '<!doctype', 9) === 0;
    }

    /**
     * Tell a document from a fragment
     *
     * @param Token $token First token that is neither whitespace nor a comment
     *
     * @return Place Place in front of it
     */
    private function begin(Token $token): Place
    {
        $isDoctype = $this->isDoctype($token);
        $isStandards = $isDoctype && preg_match('/^<!doctype[ \t\n\f\r]++html[ \t\n\f\r]*+>$/iD', $token->source) === 1;

        return $isDoctype || $token->starts(['html', 'head', 'body'])
            ? new Place(Place::DOCUMENT, null, $isStandards)
            : new Place();
    }

    /**
     * Move on behind a token
     *
     * @param Place $place Place in front of it
     * @param Token $token Token
     *
     * @return Place|null Place behind it, or null if it is unknown
     */
    private function enter(Place $place, Token $token): ?Place
    {
        $isBeforeBody = \in_array($place->name, self::BEFORE_BODY, true);
        $next = match ($token->type) {
            TokenType::StartTag => $isBeforeBody
                ? $this->startInDocument($place, $token)
                : $this->start($place, $token),
            TokenType::EndTag => $isBeforeBody
                ? $this->endInDocument($place, $token->name)
                : $this->end($place, $token->name),
            TokenType::Text => $this->enterText($place, $token),
            default => $place,
        };

        return $next instanceof Place && $next->depth <= self::MAXIMUM_DEPTH ? $next : null;
    }

    /**
     * Move on behind a text
     *
     * @param Place $place Place in front of it
     * @param Token $token Text
     *
     * @return Place|null Place behind it, or null if it is unknown
     */
    private function enterText(Place $place, Token $token): ?Place
    {
        if ($token->isBlank()) {
            return $place;
        }

        if (\in_array($place->name, self::BEFORE_BODY, true)) {
            return $this->html($place)->open('body');
        }

        return \in_array($place->name, self::TABLE, true) ? null : $place;
    }

    /**
     * Move on behind an end tag in front of the body
     *
     * @param Place  $place Place in front of it
     * @param string $name  Name of the end tag
     *
     * @return Place Place behind it
     */
    private function endInDocument(Place $place, string $name): Place
    {
        $this->hasHead = $this->hasHead || $name === 'head';

        return match ($name) {
            'head' => $this->html($place),
            'body', 'html', 'br' => $this->html($place)->open('body'),
            default => $place,
        };
    }

    /**
     * Move on behind a start tag in front of the body
     *
     * @param Place $place Place in front of it
     * @param Token $token Start tag
     *
     * @return Place|null Place behind it, or null if it is unknown
     */
    private function startInDocument(Place $place, Token $token): ?Place
    {
        $isBehindHead = $this->hasHead && $place->name !== 'head';
        if ($token->name === 'html') {
            return $this->html($place);
        }

        if ($token->name === 'head' && !$this->hasHead) {
            $this->hasHead = true;

            return $this->html($place)->open('head');
        }

        if ($token->name === 'body') {
            return $this->html($place)->open('body');
        }

        if (!$token->starts(self::HEAD) || ($isBehindHead && $token->name === 'noscript')) {
            return $this->start($this->html($place)->open('body'), $token);
        }

        $this->hasHead = true;
        $place = $isBehindHead || $place->name === 'head' ? $place : $this->html($place)->open('head');

        return \in_array($token->name, self::VOID, true) ? $place : $place->open($token->name);
    }

    /**
     * Find the place within html in front of the body
     *
     * @param Place $place Place in front of the body
     *
     * @return Place Place within html
     */
    private function html(Place $place): Place
    {
        return match ($place->name) {
            'html' => $place,
            'head' => $place->parent ?? $place,
            default => $place->open('html'),
        };
    }

    /**
     * Move on behind a start tag
     *
     * @param Place $place Place in front of it
     * @param Token $token Start tag
     *
     * @return Place|null Place behind it, or null if it is unknown
     */
    private function start(Place $place, Token $token): ?Place
    {
        $name = $token->name;
        if ($place->isForeign) {
            $isEmpty = $token->closesItself ? $place : $place->open($name);

            return $token->starts([...self::BREAKOUT, ...self::NOT_FOREIGN]) ? null : $isEmpty;
        }

        if ($name === 'body' && $place->name === '') {
            return $place->open($name);
        }

        if (!$this->isRegular($place, $name)) {
            return null;
        }

        $part = self::TABLE_PARTS[$name] ?? null;
        $place = $part === null ? $this->close($place, $name) : $this->startTablePart($place, $name, ...$part);
        $isEmpty = \in_array($name, self::VOID, true)
            || ($token->closesItself && \in_array($name, ['svg', 'math'], true));

        return $isEmpty ? $place : $place?->open($name);
    }

    /**
     * Test for an element that a browser puts at its place, instead of ignoring or moving it
     *
     * @param Place  $place Place in front of it
     * @param string $name  Name of the element
     *
     * @return boolean It stays at its place
     */
    private function isRegular(Place $place, string $name): bool
    {
        return match (true) {
            \in_array($name, ['html', 'head', 'body', 'frameset', 'frame', 'plaintext', 'image'], true) => false,
            \in_array($name, ['a', 'button', 'form', 'nobr', 'select'], true) && $place->isWithin([$name]) => false,
            // The paragraph around a fragment would close, and these elements with it
            $place->isWithin(['ruby', 'datalist']) && \in_array($name, self::CLOSES_PARAGRAPH, true) => false,
            $place->isWithin(['select'], ['template']) => \in_array($name, ['option', 'optgroup', 'hr'], true),
            $place->name === 'colgroup' => isset(self::TABLE_PARTS[$name]),
            \in_array($place->name, self::TABLE, true) => isset(self::TABLE_PARTS[$name])
                || \in_array($name, ['script', 'style', 'template'], true),
            default => true,
        };
    }

    /**
     * Close the elements that a start tag closes
     *
     * @param Place  $place Place in front of it
     * @param string $name  Name of the start tag
     *
     * @return Place|null Place behind them, or null if it is unknown
     */
    private function close(Place $place, string $name): ?Place
    {
        $closed = $place;
        $siblingsOf = $name === 'hr' && !$place->isWithin(['select']) ? '' : $name;
        foreach (self::CLOSES_SIBLINGS[$siblingsOf] ?? [] as $siblings) {
            $closed = $closed instanceof Place ? $this->closeOne($closed, $siblings, self::SIBLING_BOUNDARIES) : null;
        }

        if (!$closed instanceof Place || !\in_array($name, self::CLOSES_PARAGRAPH, true)) {
            return $closed;
        }

        $behind = $this->closeOne($closed, ['p'], self::BOUNDARIES);
        if ($name === 'table' && !$place->isStandards && $behind !== $closed) {
            return null;
        }

        $isHeading = \in_array($name, self::HEADINGS, true);

        return $isHeading && \in_array($behind?->name, self::HEADINGS, true) ? null : $behind;
    }

    /**
     * Close an element together with the elements in it that need no end tag
     *
     * @param Place        $place      Place
     * @param list<string> $names      Names of the element
     * @param list<string> $boundaries Names of elements beyond which nothing closes
     *
     * @return Place|null Place behind it, the same place if there is no such element, or null if others are open in it
     */
    private function closeOne(Place $place, array $names, array $boundaries): ?Place
    {
        for ($open = $place; $open instanceof Place; $open = $open->parent) {
            if (\in_array($open->name, $names, true)) {
                return $open->parent;
            }

            if (!\in_array($open->name, Place::IMPLIED, true)) {
                break;
            }
        }

        return $place->isWithin($names, $boundaries) ? null : $place;
    }

    /**
     * Close and open what a part of a table closes and opens
     *
     * @param Place        $place   Place in front of it
     * @param string       $name    Name of the part
     * @param list<string> $closes  Names of the elements it closes
     * @param list<string> $parents Names of the elements it can be in
     *
     * @return Place|null Place around it, or null if it is unknown
     */
    private function startTablePart(Place $place, string $name, array $closes, array $parents): ?Place
    {
        while ($place->parent instanceof Place && \in_array($place->name, [...$closes, ...Place::IMPLIED], true)) {
            $place = $place->parent;
        }

        if ($place->name === '' || $place->name === 'template') {
            return $place;
        }

        if (!\in_array($place->name, $parents, true)) {
            return null;
        }

        if ($name === 'col') {
            return $place->name === 'table' ? $place->open('colgroup') : $place;
        }

        if (!\in_array($name, ['tr', 'td', 'th'], true)) {
            return $place;
        }

        $place = $place->name === 'table' ? $place->open('tbody') : $place;

        return $name === 'tr' || $place->name === 'tr' ? $place : $place->open('tr');
    }

    /**
     * Move on behind an end tag
     *
     * @param Place  $place Place in front of it
     * @param string $name  Name of the end tag
     *
     * @return Place|null Place behind it, or null if it is unknown
     */
    private function end(Place $place, string $name): ?Place
    {
        if ($place->isForeign) {
            return $place->name === $name ? $place->parent : null;
        }

        if (\in_array($name, ['body', 'html', 'br'], true)) {
            return $place;
        }

        $closed = $place->closedBy($name);
        if ($closed instanceof Place) {
            return $closed->parent;
        }

        // An end tag without a paragraph makes an empty one, unless the paragraph began in front of the fragment
        if ($name === 'p' && $place->isWithin(['body', ...self::CLOSES_PARAGRAPH])) {
            return $place->isWithin(['p'], self::BOUNDARIES) ? null : $place;
        }

        while ($place->parent instanceof Place && \in_array($place->name, Place::IMPLIED, true)) {
            $place = $place->parent;
        }

        // The element began in front of the fragment
        return $place->name === '' ? $place : null;
    }
}
