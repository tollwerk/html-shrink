<?php

/**
 * Page as a browser reads it
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */

declare(strict_types=1);

namespace Tollwerk\HtmlShrink\Tests\Support;

use Dom\HTMLDocument;
use Dom\Text;
use Dom\XPath;

/**
 * Page as a browser reads it
 *
 * Two pages with the same outline have the same elements, attributes, comments and texts. Runs of whitespace count as
 * one space, except in elements that show or keep them, and as nothing where a browser never shows them.
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
final readonly class Page
{
    /**
     * Texts outside of the elements that show or keep their whitespace
     *
     * @var non-empty-string
     */
    private const string TEXTS = '//text()[not(ancestor::*[contains('
        . '" pre textarea script style title iframe noembed noframes xmp ", concat(" ", local-name(), " "))])]';

    /**
     * Test for a text in an element that does not show whitespace between its children
     *
     * @var non-empty-string
     */
    private const string IS_BETWEEN = 'boolean(parent::*[contains(" html head select optgroup ", '
        . 'concat(" ", local-name(), " "))])';

    /**
     * Test for the first text of the body or of an option
     *
     * @var non-empty-string
     */
    private const string IS_FIRST = 'not(preceding-sibling::node()) and (boolean(parent::*[local-name() = "body"])'
        . ' or boolean(parent::*[local-name() = "option" and ancestor::*[local-name() = "select"]]))';

    /**
     * Test for the last text of the page or of an option
     *
     * @var non-empty-string
     */
    private const string IS_LAST = 'not(following::node()) or (not(following-sibling::node())'
        . ' and boolean(parent::*[local-name() = "option" and ancestor::*[local-name() = "select"]]))';

    /**
     * Tag of a block with the whitespace around it
     *
     * @var non-empty-string
     */
    private const string BLOCK = '~\s*+(</?(?:body|caption|col|colgroup|dd|div|dl|dt|form|h1|li|main|nav|ol|optgroup'
        . '|option|p|pre|table|tbody|td|tfoot|th|thead|tr|ul)(?:\s[^>]*+)?>)\s*+~';

    /**
     * Constructor
     *
     * @param string $html Markup
     */
    public function __construct(private string $html) {}

    /**
     * Write the tree of the page
     *
     * @param boolean $hasBlockWhitespace Whitespace next to the tags of blocks counts
     *
     * @return string Markup with every tag
     */
    public function outline(bool $hasBlockWhitespace = true): string
    {
        $document = HTMLDocument::createFromString($this->html, LIBXML_NOERROR);
        $path = new XPath($document);
        // Backwards, because the text in front of a removed last text is the last one then
        foreach (array_reverse(iterator_to_array($path->query(self::TEXTS))) as $text) {
            if (!$text instanceof Text) {
                continue;
            }

            $data = preg_replace('/[ \t\n\f\r]+/', ' ', $text->data) ?? $text->data;
            $data = $path->evaluate(self::IS_FIRST, $text) === true ? ltrim($data, ' ') : $data;
            $data = $path->evaluate(self::IS_LAST, $text) === true ? rtrim($data, ' ') : $data;
            $text->data = $data;
            if ($data !== '' && ($data !== ' ' || $path->evaluate(self::IS_BETWEEN, $text) !== true)) {
                continue;
            }

            $text->remove();
        }

        $html = $document->saveHtml();

        return $hasBlockWhitespace ? $html : preg_replace(self::BLOCK, '$1', $html) ?? $html;
    }
}
