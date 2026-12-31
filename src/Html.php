<?php

/**
 * Shrinks HTML by the rules of HTML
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
 * Shrinks HTML by the rules of HTML
 *
 * A browser reads the same elements, attributes and texts from the result, except for whitespace: Runs of it become one
 * space, as a browser shows them, and the space goes where a browser never shows it. Tags and quotes that HTML does not
 * need go. Scripts, styles and the elements pre and textarea keep their content, and non-breaking spaces stay, which
 * are no whitespace in HTML. Comments stay unless the constructor says otherwise. A text that shows its line breaks
 * through the CSS property white-space loses them.
 *
 * The markup is read once from start to end, without a tree and without an expression that can give up. A fragment can
 * begin and end within any element: What depends on the unknown markup around it stays.
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
final readonly class Html implements Shrinker
{
    /**
     * Constructor
     *
     * Software that replaces comments later on, such as TYPO3 with the parts of a page it does not cache, needs these
     * comments. They stay as they are, with their whitespace.
     *
     * @param list<string>|null $keptComments Remove comments, except those whose content begins with one of these
     *                                        strings; null keeps all comments
     * @param list<Option>      $options      Options
     */
    public function __construct(private ?array $keptComments = null, private array $options = []) {}

    /**
     * Shrink a document or a fragment
     *
     * @param string $html Markup
     *
     * @return string Markup
     */
    public function shrink(string $html): string
    {
        // The order matters: A comment separates texts, and attributes and whitespace make tags necessary
        $tokens = new Tokenizer()->tokenize($html);
        $tokens = $this->has(Option::HtmlScripts) ? $this->shrinkScripts($tokens) : $tokens;
        $tokens = new Comments($this->keptComments)->remove($tokens);
        $tokens = new Attributes($this->options)->shorten($tokens);
        $tokens = new Nesting()->follow($tokens);
        $tokens = new Whitespace($this->has(Option::BlockWhitespace))->shrink($tokens);
        $tokens = new OptionalTags(
            $this->has(Option::DocumentEndTags),
            $this->has(Option::BodyStartTag),
        )->remove($tokens);
        $writer = new Writer($this->has(Option::KeepQuotes));
        $shrunk = '';
        foreach ($tokens as $token) {
            $shrunk .= $writer->write($token);
        }

        return $shrunk;
    }

    /**
     * Shrink the scripts that hold HTML
     *
     * @param iterable<Token> $tokens Tokens
     *
     * @return Generator<integer, Token> Tokens
     */
    private function shrinkScripts(iterable $tokens): Generator
    {
        $isHtml = false;
        foreach ($tokens as $token) {
            yield $isHtml && $token->type === TokenType::RawText
                ? $token->withSource($this->shrink($token->source))
                : $token;
            $isHtml = $token->starts(['script']) && $this->holdsHtml($token);
        }
    }

    /**
     * Test for a script that holds HTML
     *
     * @param Token $script Start tag of the script
     *
     * @return boolean Its type is text/html
     */
    private function holdsHtml(Token $script): bool
    {
        foreach ($script->attributes ?? [] as $attribute) {
            if (strtolower($attribute->name) === 'type') {
                // The first attribute of a name counts
                return strtolower(trim($attribute->value, Tokenizer::WHITESPACE)) === 'text/html';
            }
        }

        return false;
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
