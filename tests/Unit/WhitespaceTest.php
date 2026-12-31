<?php

/**
 * Tests of whitespace that a browser never shows
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */

declare(strict_types=1);

namespace Tollwerk\HtmlShrink\Tests\Unit;

use Iterator;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tollwerk\HtmlShrink\Html;

/**
 * Tests of whitespace that a browser never shows
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class WhitespaceTest extends TestCase
{
    /**
     * Whitespace goes where a browser never shows it, and stays elsewhere
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideWhitespace')]
    public function testRemovesWhitespace(string $html, string $expected): void
    {
        $shrinker = new Html();

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideWhitespace(): Iterator
    {
        yield 'head' => [
            "<!DOCTYPE html>\n<html lang=\"a\">\n<head class=\"b\">\n<title>c  d</title>\n<meta>\n"
                . "</head>\n<body class=\"e\">",
            '<!DOCTYPE html><html lang=a><head class=b><title>c  d</title><meta></head><body class=e>',
        ];
        yield 'head without tags' => [
            "<!DOCTYPE html>\n<title>a</title>\n<link>\n<p>b",
            '<!DOCTYPE html><title>a</title><link><p>b',
        ];
        yield 'behind a script in the head' => [
            '<!DOCTYPE html><title>a</title> <script>b</script> <script>c</script> <div>',
            '<!DOCTYPE html><title>a</title><script>b</script><script>c</script><div>',
        ];
        yield 'noscript in the head' => [
            '<!DOCTYPE html><title>a</title> <noscript> <link> </noscript> <meta>',
            '<!DOCTYPE html><title>a</title><noscript> <link> </noscript><meta>',
        ];
        yield 'edges of the body' => [
            '<!DOCTYPE html><body class="a"> b <i>c</i> d </body> </html> ',
            '<!DOCTYPE html><body class=a>b <i>c</i> d</body></html>',
        ];
        yield 'edges of the body between elements' => [
            "<!DOCTYPE html><body class=\"a\"> <i>b</i> </body>\n</html>\n",
            '<!DOCTYPE html><body class=a><i>b</i></body></html>',
        ];
        yield 'comments' => [
            '<!DOCTYPE html> <!-- a --> <html lang="b"> <!-- c --> <title>d</title> <!-- e --> '
                . '<body class="f"> <!-- g --> </body>',
            '<!DOCTYPE html><!-- a --><html lang=b> <!-- c --> <title>d</title> <!-- e --> '
                . '<body class=f> <!-- g --> </body>',
        ];
        yield 'second body' => ['<!DOCTYPE html><body class="a">b<body> c', '<!DOCTYPE html><body class=a>b<body> c'];
        yield 'select' => [
            '<select> <option> a  b </option> <optgroup label="c"> <option> </option> </optgroup> <hr> '
                . '<option>d </select> e',
            '<select><option>a b<optgroup label=c><option><hr><option>d</select> e',
        ];
        yield 'select with a comment' => [
            '<select> <!-- a --> <option>b</select>',
            '<select> <!-- a --> <option>b</select>',
        ];
        yield 'option of a datalist' => [
            '<datalist> <option> a </option> </datalist>',
            '<datalist> <option> a </option> </datalist>',
        ];
        yield 'text in a select' => ['<select> a <option>b</select>', '<select> a <option>b</select>'];
        yield 'head elements in a fragment' => ['<meta> <link> <meta>', '<meta> <link> <meta>'];
        yield 'edges of a fragment' => [' <p>a</p> ', ' <p>a</p> '];
        yield 'end of the page in a fragment' => ['a </div> </body> </html> ', 'a </div></body></html>'];
        yield 'fragment of whitespace' => [' ', ' '];
        yield 'fragment of a comment' => [' <!-- a --> ', ' <!-- a --> '];
        yield 'rest of a document behind it' => [
            '<!DOCTYPE html><p>a</p> </body> <p>b',
            '<!DOCTYPE html><p>a</p></body> <p>b',
        ];
    }
}
