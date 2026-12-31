<?php

/**
 * Options for shrinking HTML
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
 * Options for shrinking HTML
 *
 * By default, Html removes only what changes neither the elements nor the look of a page.
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
enum Option
{
    /**
     * Remove the whitespace next to the tags of blocks, list items and parts of tables
     *
     * Such a space gets visible only if CSS shows these elements in a line, as with inline-block. Text browsers do so
     * with elements such as section, figure and details, so a space next to a text or between two of them stays.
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
     * Shrink the content of a script with the type text/html as a fragment, with the same options
     *
     * JavaScript puts it into the page later on. A script that compares the text itself finds another one.
     */
    case HtmlScripts;

    /**
     * Remove the end tags of head, body and html as well
     *
     * They stay by default because other software looks for them to insert its own markup, such as structured data at
     * the end of the head or a debug toolbar at the end of the body.
     */
    case DocumentEndTags;

    /**
     * Remove the start tag of body as well
     *
     * It stays by default because other software looks for it to insert its own markup, such as a sprite of icons.
     */
    case BodyStartTag;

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
