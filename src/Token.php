<?php

/**
 * Part of the markup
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
 * Part of the markup
 *
 * A tag, a comment or a text.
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
final readonly class Token
{
    /**
     * Constructor
     *
     * @param TokenType            $type           Kind
     * @param string               $source         Markup, byte by byte
     * @param string               $name           Name of the element in lower case, for a start tag or an end tag
     * @param list<Attribute>|null $attributes     Attributes of a tag, or null if the tag must stay as it is
     * @param boolean              $closesItself   The tag ends with a slash, which counts within SVG and MathML
     * @param boolean              $isPreformatted It is within a pre element
     * @param boolean              $isForeign      It is within SVG or MathML
     */
    public function __construct(
        public TokenType $type,
        public string $source,
        public string $name = '',
        public ?array $attributes = [],
        public bool $closesItself = false,
        public bool $isPreformatted = false,
        public bool $isForeign = false,
    ) {}

    /**
     * Test for a start tag
     *
     * @param list<string> $names Names of elements
     *
     * @return boolean It is the start tag of one of the elements
     */
    public function starts(array $names): bool
    {
        return $this->type === TokenType::StartTag && \in_array($this->name, $names, true);
    }

    /**
     * Test for an end tag
     *
     * @param list<string> $names Names of elements
     *
     * @return boolean It is the end tag of one of the elements
     */
    public function ends(array $names): bool
    {
        return $this->type === TokenType::EndTag && \in_array($this->name, $names, true);
    }

    /**
     * Test for a text of nothing but whitespace
     *
     * @return boolean It is a text without a visible character
     */
    public function isBlank(): bool
    {
        return $this->type === TokenType::Text && trim($this->source, Tokenizer::WHITESPACE) === '';
    }

    /**
     * Test for a comment, or for markup that a browser reads as one
     *
     * Other software may replace it later on, so nothing is known about the content in its place.
     *
     * @return boolean It is a comment
     */
    public function isComment(): bool
    {
        return $this->type === TokenType::Comment || $this->type === TokenType::Declaration;
    }

    /**
     * Copy with other attributes
     *
     * @param list<Attribute> $attributes Attributes
     *
     * @return self Copy
     */
    public function withAttributes(array $attributes): self
    {
        return clone($this, ['attributes' => $attributes]);
    }

    /**
     * Copy with other markup
     *
     * @param string $source Markup
     *
     * @return self Copy
     */
    public function withSource(string $source): self
    {
        return clone($this, ['source' => $source]);
    }
}
