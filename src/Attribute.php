<?php

/**
 * Attribute of a tag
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
 * Attribute of a tag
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
final readonly class Attribute
{
    /**
     * Constructor
     *
     * @param string  $name     Name as written
     * @param string  $value    Value as written, with its character references and without quotes
     * @param boolean $isQuoted The value has quotes
     */
    public function __construct(public string $name, public string $value = '', public bool $isQuoted = false) {}
}
