<?php

/**
 * Removes values and attributes that mean nothing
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
 * Removes values and attributes that mean nothing
 *
 * The page works the same, but CSS and JavaScript can look for each of them, so every rule is an option. Custom
 * elements keep their attributes, because they can give them any meaning.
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
final readonly class Attributes
{
    /**
     * Attributes that are on or off, whatever their value is
     *
     * @var list<non-empty-string>
     */
    private const array BOOLEAN = [
        'allowfullscreen', 'async', 'autofocus', 'autoplay', 'checked', 'controls', 'default', 'defer', 'disabled',
        'formnovalidate', 'inert', 'ismap', 'itemscope', 'multiple', 'muted', 'nomodule', 'novalidate', 'open',
        'playsinline', 'readonly', 'required', 'reversed', 'selected',
    ];

    /**
     * Default values by element and attribute
     *
     * @var array<non-empty-string, array<non-empty-string, non-empty-string>>
     */
    private const array DEFAULTS = [
        'area' => ['shape' => 'rect'],
        'button' => ['type' => 'submit'],
        'col' => ['span' => '1'],
        'colgroup' => ['span' => '1'],
        'form' => ['enctype' => 'application/x-www-form-urlencoded', 'method' => 'get'],
        'iframe' => ['loading' => 'eager'],
        'img' => ['decoding' => 'auto', 'fetchpriority' => 'auto', 'loading' => 'eager'],
        'link' => ['fetchpriority' => 'auto', 'media' => 'all', 'type' => 'text/css'],
        'script' => ['fetchpriority' => 'auto', 'type' => 'text/javascript'],
        'style' => ['media' => 'all', 'type' => 'text/css'],
        'td' => ['colspan' => '1', 'rowspan' => '1'],
        'textarea' => ['wrap' => 'soft'],
        'th' => ['colspan' => '1', 'rowspan' => '1'],
        'track' => ['kind' => 'subtitles'],
    ];

    /**
     * Further types of JavaScript
     *
     * @var list<non-empty-string>
     */
    private const array JAVASCRIPT = ['application/javascript', 'application/x-javascript', 'text/ecmascript'];

    /**
     * Constructor
     *
     * @param list<Option> $options Options
     */
    public function __construct(private array $options) {}

    /**
     * Shorten the attributes of the start tags
     *
     * @param iterable<Token> $tokens Tokens
     *
     * @return Generator<integer, Token> Tokens
     */
    public function shorten(iterable $tokens): Generator
    {
        foreach ($tokens as $token) {
            yield $token->type !== TokenType::StartTag || ($token->attributes ?? []) === []
                || str_contains($token->name, '-')
                ? $token
                : $token->withAttributes($this->shortenAll($token->name, $token->attributes ?? []));
        }
    }

    /**
     * Shorten the attributes of an element
     *
     * @param string          $element    Name of the element
     * @param list<Attribute> $attributes Attributes
     *
     * @return list<Attribute> Attributes
     */
    private function shortenAll(string $element, array $attributes): array
    {
        $values = [];
        $kept = [];
        foreach ($attributes as $attribute) {
            // A browser ignores a second attribute of the same name, also if the first one goes
            $values += [strtolower($attribute->name) => strtolower($attribute->value)];
        }

        $names = [];
        foreach ($attributes as $attribute) {
            $name = strtolower($attribute->name);
            if (isset($names[$name])) {
                continue;
            }

            $names[$name] = true;
            $attribute = $this->shortenOne($element, $name, $attribute);
            if ($this->isEmpty($name, $attribute) || $this->isDefault($element, $name, $values)) {
                continue;
            }

            $kept[] = $attribute;
        }

        return $kept;
    }

    /**
     * Shorten the value of an attribute
     *
     * @param string    $element   Name of the element
     * @param string    $name      Name of the attribute in lower case
     * @param Attribute $attribute Attribute
     *
     * @return Attribute Attribute
     */
    private function shortenOne(string $element, string $name, Attribute $attribute): Attribute
    {
        if ($name === 'class' && $this->has(Option::ClassWhitespace)) {
            $value = preg_replace('/[ \t\n\f\r]++/', ' ', $attribute->value) ?? $attribute->value;

            return new Attribute($attribute->name, trim($value, ' '), $attribute->isQuoted);
        }

        // Elsewhere, loop is the number of repetitions
        $isBoolean = \in_array($name, self::BOOLEAN, true)
            || ($name === 'loop' && \in_array($element, ['audio', 'video'], true));

        return $isBoolean && $this->has(Option::BooleanAttributes) ? new Attribute($attribute->name) : $attribute;
    }

    /**
     * Test for an attribute that means nothing without a value
     *
     * @param string    $name      Name in lower case
     * @param Attribute $attribute Attribute
     *
     * @return boolean It has no value and means nothing
     */
    private function isEmpty(string $name, Attribute $attribute): bool
    {
        if (!$this->has(Option::EmptyAttributes)) {
            return false;
        }

        if ($name === 'id' || $name === 'dir') {
            return $attribute->value === '';
        }

        return trim($attribute->value, Tokenizer::WHITESPACE) === ''
            && ($name === 'class' || $name === 'style' || preg_match('/^on[a-z]++$/D', $name) === 1);
    }

    /**
     * Test for an attribute with its default value
     *
     * @param string                $element Name of the element
     * @param string                $name    Name of the attribute in lower case
     * @param array<string, string> $values  Values of all attributes of the element in lower case
     *
     * @return boolean It has its default value
     */
    private function isDefault(string $element, string $name, array $values): bool
    {
        $default = self::DEFAULTS[$element][$name] ?? null;
        if ($default === null || !$this->has(Option::DefaultAttributes)) {
            return false;
        }

        $value = $values[$name] ?? '';
        $isDefault = $value === $default;
        if ($name !== 'type') {
            return $isDefault;
        }

        return match ($element) {
            // Without a type, a command makes the button one that submits nothing
            'button' => $isDefault && !isset($values['command']) && !isset($values['commandfor']),
            // The type of another link tells the browser more than the kind of a style sheet
            'link' => $isDefault && \in_array($values['rel'] ?? '', ['stylesheet', 'alternate stylesheet'], true),
            // Without a type, the obsolete attribute language counts
            'script' => ($isDefault || \in_array($value, self::JAVASCRIPT, true))
                && !isset($values['language']),
            default => $isDefault,
        };
    }

    /**
     * Test for an option
     *
     * @param Option $option Option
     *
     * @return boolean The option is set
     */
    private function has(Option $option): bool
    {
        return \in_array($option, $this->options, true);
    }
}
