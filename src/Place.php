<?php

/**
 * Place within the open elements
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
 * Place within the open elements
 *
 * A linked list: every place knows the open element around it. A fragment begins at a place without a name, because the
 * elements around it are unknown, and a document begins at the place DOCUMENT.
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
final readonly class Place
{
    /**
     * Name of the place around the html element
     *
     * @var non-empty-string
     */
    public const string DOCUMENT = '#document';

    /**
     * Elements that the end tag of a block closes
     *
     * @var list<non-empty-string>
     */
    public const array IMPLIED = ['p', 'li', 'dd', 'dt', ...self::IMPLIED_INLINE];

    /**
     * Elements that an end tag further out closes, and that do not stop the search for its element
     *
     * @var list<non-empty-string>
     */
    private const array IMPLIED_INLINE = ['option', 'optgroup', 'rb', 'rp', 'rt', 'rtc'];

    /**
     * Elements that the end tag of a part of a table closes
     *
     * @var array<non-empty-string, list<non-empty-string>>
     */
    private const array IMPLIED_IN_TABLE = [
        'tr' => ['td', 'th'],
        'thead' => ['td', 'th', 'tr'],
        'tbody' => ['td', 'th', 'tr'],
        'tfoot' => ['td', 'th', 'tr'],
        'table' => ['td', 'th', 'tr', 'thead', 'tbody', 'tfoot', 'caption', 'colgroup'],
    ];

    /**
     * Elements whose end tag closes the elements in IMPLIED
     *
     * @var list<non-empty-string>
     */
    private const array BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'button', 'caption', 'center', 'dd', 'details', 'dialog', 'dir',
        'div', 'dl', 'dt', 'fieldset', 'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'header', 'hgroup', 'li', 'listing', 'main', 'marquee', 'menu', 'nav', 'object', 'ol', 'p', 'pre', 'search',
        'section', 'summary', 'table', 'tbody', 'td', 'template', 'tfoot', 'th', 'thead', 'tr', 'ul',
    ];

    /**
     * Elements within SVG and MathML whose content is HTML
     *
     * @var list<non-empty-string>
     */
    private const array INTEGRATION = ['foreignobject', 'desc', 'title', 'mi', 'mo', 'mn', 'ms', 'mtext'];

    /**
     * Constructor
     *
     * @param string    $name        Name of the innermost open element
     * @param self|null $parent      Place around it
     * @param boolean   $isStandards The page has the doctype of HTML, so that a table closes a paragraph
     * @param boolean   $isForeign   The content is SVG or MathML
     * @param integer   $depth       Number of open elements
     */
    public function __construct(
        public string $name = '',
        public ?self $parent = null,
        public bool $isStandards = false,
        public bool $isForeign = false,
        public int $depth = 0,
    ) {}

    /**
     * Open an element
     *
     * @param string $name Name of the element
     *
     * @return self Place within it
     */
    public function open(string $name): self
    {
        $isForeign = $name === 'svg' || $name === 'math'
            || ($this->isForeign && !\in_array($name, self::INTEGRATION, true));

        return new self($name, $this, $this->isStandards, $isForeign, $this->depth + 1);
    }

    /**
     * Find the element that an end tag closes, together with the elements in it that need no end tag
     *
     * @param string $name Name of the end tag
     *
     * @return self|null Place within that element, or null if the end tag does not fit
     */
    public function closedBy(string $name): ?self
    {
        $implied = self::IMPLIED_IN_TABLE[$name] ?? [];
        $implied = [...$implied, ...(\in_array($name, self::BLOCKS, true) ? self::IMPLIED : self::IMPLIED_INLINE)];
        $place = $this;
        while ($place instanceof self && $place->name !== $name) {
            $place = \in_array($place->name, $implied, true) ? $place->parent : null;
        }

        return $place;
    }

    /**
     * Test for an open element
     *
     * @param list<string> $names      Names of elements
     * @param list<string> $boundaries Names of elements that end the search
     *
     * @return boolean One of the elements is open
     */
    public function isWithin(array $names, array $boundaries = []): bool
    {
        for ($place = $this; $place instanceof self; $place = $place->parent) {
            if (\in_array($place->name, $names, true)) {
                return true;
            }

            if (\in_array($place->name, $boundaries, true)) {
                return false;
            }
        }

        return false;
    }
}
