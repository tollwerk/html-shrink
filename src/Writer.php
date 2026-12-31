<?php

/**
 * Writes tokens in their shortest form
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
 * Writes tokens in their shortest form
 *
 * A browser reads the same names, values and texts from it.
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
final readonly class Writer
{
    /**
     * Characters that a value without quotes cannot have
     *
     * @var non-empty-string
     */
    private const string NEEDS_QUOTES = Tokenizer::WHITESPACE . '"\'=<>`';

    /**
     * Constructor
     *
     * @param boolean $keepsQuotes Keep the quotes around values
     */
    public function __construct(private bool $keepsQuotes) {}

    /**
     * Write a token
     *
     * @param Token $token Token
     *
     * @return string Markup
     */
    public function write(Token $token): string
    {
        return match ($token->type) {
            // The text behind the last "&amp;" is unknown, because a fragment can end there
            TokenType::Text => preg_replace('/&amp;(?=[^A-Za-z0-9#])/', '&', $token->source) ?? $token->source,
            TokenType::StartTag => $this->writeStartTag($token),
            TokenType::EndTag => $token->attributes === null
                ? $token->source
                : substr($token->source, 0, 2 + \strlen($token->name)) . '>',
            default => $token->source,
        };
    }

    /**
     * Write a start tag
     *
     * @param Token $token Start tag
     *
     * @return string Markup
     */
    private function writeStartTag(Token $token): string
    {
        if ($token->attributes === null) {
            return $token->source;
        }

        $tag = substr($token->source, 0, 1 + \strlen($token->name));
        $names = [];
        $isQuoted = true;
        foreach ($token->attributes as $attribute) {
            $name = strtolower($attribute->name);
            // A browser ignores a second attribute of the same name
            if (isset($names[$name])) {
                continue;
            }

            $names[$name] = true;
            $value = $this->writeValue($attribute);
            $isQuoted = $value === '' || $value[0] === '"' || $value[0] === "'";
            $tag .= ' ' . $attribute->name . ($value === '' ? '' : '=' . $value);
        }

        if (!$token->closesItself || $this->isSlashUseless($token)) {
            return $tag . '>';
        }

        // The slash would belong to a value without quotes
        return $tag . ($isQuoted ? '/>' : ' />');
    }

    /**
     * Test for a slash at the end of a tag that means nothing
     *
     * @param Token $token Start tag
     *
     * @return boolean The slash means nothing
     */
    private function isSlashUseless(Token $token): bool
    {
        return \in_array($token->name, Nesting::VOID, true)
            && (!$token->isForeign || \in_array($token->name, Nesting::BREAKOUT, true));
    }

    /**
     * Write the value of an attribute
     *
     * @param Attribute $attribute Attribute
     *
     * @return string Value with quotes if it needs some, or an empty string for an empty value
     */
    private function writeValue(Attribute $attribute): string
    {
        $value = preg_replace('/&amp;(?=[A-Za-z0-9]++=|[^A-Za-z0-9#]|$)/D', '&', $attribute->value)
            ?? $attribute->value;
        if (!$attribute->isQuoted || $value === '') {
            return $value;
        }

        $value = preg_replace(
            ['/&(?:quot|#0*+34|#[xX]0*+22);/', '/&(?:apos|#0*+39|#[xX]0*+27);/'],
            ['"', "'"],
            $value,
        ) ?? $value;
        if (!$this->keepsQuotes && strcspn($value, self::NEEDS_QUOTES) === \strlen($value)) {
            return $value;
        }

        return substr_count($value, '"') <= substr_count($value, "'")
            ? '"' . str_replace('"', '&#34;', $value) . '"'
            : "'" . str_replace("'", '&#39;', $value) . "'";
    }
}
