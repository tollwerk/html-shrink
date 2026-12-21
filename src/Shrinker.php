<?php

/**
 * Shrinks HTML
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
 * Shrinks HTML
 *
 * @category  Jkphl
 * @package   Jkphl\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://code.tollwerk.net/joschi-kuphal/html-shrink
 */
interface Shrinker
{
    /**
     * Shrink a document or a fragment
     *
     * If the markup cannot be read, it comes back unchanged or shrunk in part, never broken.
     *
     * @param string $html Markup
     *
     * @return string Markup
     */
    public function shrink(string $html): string;
}
