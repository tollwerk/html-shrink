<?php

/**
 * Kinds of tokens
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */

declare(strict_types=1);

namespace Jkphl\HtmlShrink;

/**
 * Kinds of tokens
 *
 * @internal
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */
enum TokenType
{
    /**
     * Text whose whitespace a browser collapses, also a "<" within a text
     */
    case Text;

    /**
     * Content of an element such as script or textarea, in which nothing is a tag or a comment
     */
    case RawText;

    /**
     * Start tag, with its attributes
     */
    case StartTag;

    /**
     * End tag
     */
    case EndTag;

    /**
     * Comment
     */
    case Comment;

    /**
     * Doctype, processing instruction and everything else a browser reads up to the next ">"
     */
    case Declaration;
}
