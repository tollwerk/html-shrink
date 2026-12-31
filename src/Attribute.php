<?php

/**
 * Attribute of a tag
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
 * Attribute of a tag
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
