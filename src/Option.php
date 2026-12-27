<?php

/**
 * Options for shrinking HTML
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
 * Options for shrinking HTML
 *
 * By default, Html removes only what changes neither the elements nor the look of a page.
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */
enum Option
{
    /**
     * Remove the whitespace next to the tags of blocks, list items and parts of tables
     *
     * Such a space gets visible only if CSS shows these elements in a line, as with inline-block.
     */
    case BlockWhitespace;

    /**
     * Remove the values of boolean attributes, as in disabled="disabled"
     *
     * CSS and JavaScript that look for the value no longer find it.
     */
    case BooleanAttributes;

    /**
     * Remove runs of whitespace and whitespace at the edges of the attribute class
     *
     * CSS and JavaScript that compare the whole value no longer find it.
     */
    case ClassWhitespace;

    /**
     * Remove attributes whose value is the default, such as method="get" of a form
     *
     * CSS and JavaScript that look for the attribute no longer find it. The type of an input stays, because many style
     * sheets look for type="text".
     */
    case DefaultAttributes;

    /**
     * Remove the end tags of body and html as well
     *
     * They stay by default because other software looks for them to insert its own markup, such as a debug toolbar.
     */
    case DocumentEndTags;

    /**
     * Remove class, id, style, dir and event handlers without a value
     *
     * CSS and JavaScript that look for the attribute no longer find it.
     */
    case EmptyAttributes;

    /**
     * Keep the quotes around the values of attributes
     *
     * The markup gets longer, but may get shorter after a compression with Brotli.
     */
    case KeepQuotes;
}
