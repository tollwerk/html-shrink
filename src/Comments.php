<?php

/**
 * Removes comments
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
 * Removes comments
 *
 * Joins the texts around a removed comment, and the parts of a text around a "<", so that a text is one token.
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
final readonly class Comments
{
    /**
     * Number of bytes at the end of a text that can be the beginning of a character reference
     *
     * @var positive-int
     */
    private const int REFERENCE = 100;

    /**
     * Constructor
     *
     * @param list<string>|null $kept Beginnings of the comments to keep, or null to keep all comments
     */
    public function __construct(private ?array $kept) {}

    /**
     * Remove the comments
     *
     * @param iterable<Token> $tokens Tokens
     *
     * @return Generator<integer, Token> Tokens
     */
    public function remove(iterable $tokens): Generator
    {
        $text = null;
        $source = '';
        foreach ($tokens as $token) {
            if ($token->type === TokenType::Text) {
                $text ??= $token;
                $source .= $token->source;

                continue;
            }

            if ($this->isRemovable($token, $source)) {
                continue;
            }

            if ($text instanceof Token) {
                yield $text->withSource($source);
            }

            $text = null;
            $source = '';
            yield $token;
        }

        if (!($text instanceof Token)) {
            return;
        }

        yield $text->withSource($source);
    }

    /**
     * Test for a comment to remove
     *
     * A comment that separates a "<" or the beginning of a character reference from the text behind it stays, because
     * both would become a tag or a character without it.
     *
     * @param Token  $token Token
     * @param string $text  Text in front of it
     *
     * @return boolean It is a comment to remove
     */
    private function isRemovable(Token $token, string $text): bool
    {
        if ($this->kept === null || $token->type !== TokenType::Comment || $token->isPreformatted) {
            return false;
        }

        // A comment without an end stays
        if (preg_match('/^<!--(?:-?|.*--!?)>$/sD', $token->source) !== 1) {
            return false;
        }

        if (preg_match('/(?:<|&[#a-z0-9]*+)$/iD', substr($text, -self::REFERENCE)) === 1) {
            return false;
        }

        return !array_any(
            $this->kept,
            static fn(string $beginning): bool => str_starts_with(substr($token->source, 4), $beginning),
        );
    }
}
