<?php

/**
 * Tests of the options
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
use Tollwerk\HtmlShrink\Option;

/**
 * Tests of the options
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class OptionsTest extends TestCase
{
    /**
     * BlockWhitespace removes the whitespace next to blocks
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideBlockWhitespace')]
    public function testBlockWhitespace(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::BlockWhitespace]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideBlockWhitespace(): Iterator
    {
        yield 'list' => [
            '<ul> <li> a </li> <li><b> b </b> c </li> </ul>',
            '<ul><li>a<li><b> b </b> c</ul>',
        ];
        yield 'table' => [
            '<table> <tr> <td> a </td> <td>b</td> </tr> </table> c',
            '<table><tr><td>a<td>b</table>c',
        ];
        yield 'paragraphs' => [
            '<div> <p> a <i>b</i> </p> <p>c</p> d <hr> e </div>',
            '<div><p>a <i>b</i><p>c</p>d<hr>e</div>',
        ];
        yield 'elements that text browsers show in the line' => [
            '<div> <details> <summary> a </summary> b </details> <section> <p>c</p> </section> </div>',
            '<div><details> <summary> a </summary> b </details> <section><p>c</p></section></div>',
        ];
        yield 'text around pre' => [
            'a <pre> b </pre> c',
            'a<pre> b </pre>c',
        ];
        yield 'comment' => [
            '<div> <!-- a --> <p>b</p> <!-- c --> </div>',
            '<div> <!-- a --> <p>b</p> <!-- c --> </div>',
        ];
        yield 'invisible element between blocks' => [
            '<div></div> <script></script> <div></div>',
            '<div></div><script></script><div></div>',
        ];
        yield 'elements in a line' => [
            '<i>a</i> <b>b</b> <br> <img> <button>c</button> <dialog></dialog> d',
            '<i>a</i> <b>b</b> <br> <img> <button>c</button> <dialog></dialog> d',
        ];
        yield 'edges of a fragment' => [
            ' <div>a</div> ',
            ' <div>a</div> ',
        ];
        yield 'end of an element in front of a fragment' => [
            'a </div> b',
            'a</div>b',
        ];
        yield 'end tag that a browser ignores' => [
            '<!DOCTYPE html>a </div> b </section> c',
            '<!DOCTYPE html>a </div> b </section> c',
        ];
        yield 'SVG' => [
            '<svg> <text>a</text> <li/> b</svg>',
            '<svg> <text>a</text> <li/> b</svg>',
        ];
    }

    /**
     * BooleanAttributes removes the values of boolean attributes
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideBooleanAttributes')]
    public function testBooleanAttributes(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::BooleanAttributes]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideBooleanAttributes(): Iterator
    {
        yield 'boolean attributes' => [
            '<input DISABLED="disabled" checked="true" required=""><video loop="loop">',
            '<input DISABLED checked required><video loop>',
        ];
        yield 'other attributes' => [
            '<div hidden=until-found draggable=true><a download=b><marquee loop=3>',
            '<div hidden=until-found draggable=true><a download=b><marquee loop=3>',
        ];
        yield 'custom element' => [
            '<x-y disabled=false>',
            '<x-y disabled=false>',
        ];
    }

    /**
     * ClassWhitespace removes whitespace in classes
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideClassWhitespace')]
    public function testClassWhitespace(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::ClassWhitespace]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideClassWhitespace(): Iterator
    {
        yield 'class' => [
            "<p class=\" a\n  b \"><p class=\" \"><x-y class=\" a \"></x-y>",
            '<p class="a b"><p class><x-y class=" a "></x-y>',
        ];
        yield 'other attributes' => [
            '<p title=" a  b ">',
            '<p title=" a  b ">',
        ];
    }

    /**
     * EmptyAttributes removes empty attributes
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideEmptyAttributes')]
    public function testEmptyAttributes(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::EmptyAttributes]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideEmptyAttributes(): Iterator
    {
        yield 'empty attributes' => [
            '<p class="" ID="" style=" " dir="" onclick="">',
            '<p>',
        ];
        yield 'attributes that mean something without a value' => [
            '<img alt title lang id=" " value name data-a>',
            '<img alt title lang id=" " value name data-a>',
        ];
        yield 'custom element' => [
            '<x-y class>',
            '<x-y class>',
        ];
        yield 'second attribute of the same name' => [
            '<p class="" class="a">',
            '<p>',
        ];
        yield 'start tag that becomes optional' => [
            '<table><tbody class=""><tr><td>a</table>',
            '<table><tr><td>a</table>',
        ];
    }

    /**
     * DefaultAttributes removes default values
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideDefaultAttributes')]
    public function testDefaultAttributes(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::DefaultAttributes]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideDefaultAttributes(): Iterator
    {
        yield 'script' => [
            '<script type="Text/JavaScript"></script><script type="application/javascript"></script>',
            '<script></script><script></script>',
        ];
        yield 'other scripts' => [
            '<script type=module></script><script type=application/ld+json></script>'
                . '<script type=text/javascript language=a></script>',
            '<script type=module></script><script type=application/ld+json></script>'
                . '<script type=text/javascript language=a></script>',
        ];
        yield 'style sheets' => [
            '<style type="text/css" media="all"></style><link rel="stylesheet" type="text/css" media="all">',
            '<style></style><link rel=stylesheet>',
        ];
        yield 'other link' => [
            '<link rel=preload type=text/css><link type=text/css>',
            '<link rel=preload type=text/css><link type=text/css>',
        ];
        yield 'form' => [
            '<form method="GET" enctype="application/x-www-form-urlencoded"><button type="submit">a</button></form>',
            '<form><button>a</button></form>',
        ];
        yield 'other values' => [
            '<form method=post><button type=button>a</button><button type=submit command=a></button>'
                . '<button type=submit commandfor=a></button><input type=text></form>',
            '<form method=post><button type=button>a</button><button type=submit command=a></button>'
                . '<button type=submit commandfor=a></button><input type=text></form>',
        ];
        yield 'cells' => [
            '<table><tr><td colspan="1" rowspan="1">a<th colspan="2">b</table>',
            '<table><tr><td>a<th colspan=2>b</table>',
        ];
        yield 'images' => [
            '<img loading="eager" decoding="auto" fetchpriority="auto"><img loading="lazy">',
            '<img><img loading=lazy>',
        ];
        yield 'second attribute of the same name' => [
            '<form method="get" method="post"></form>',
            '<form></form>',
        ];
    }

    /**
     * HtmlScripts shrinks a script that holds HTML, with the other options
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideHtmlScripts')]
    public function testHtmlScripts(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::HtmlScripts, Option::BlockWhitespace]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide markup and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideHtmlScripts(): Iterator
    {
        yield 'list' => [
            '<script type="text/html" data-a=""><ul class="b">  <li>c</li>  <li>d</li>  </ul></script>',
            '<script type=text/html data-a><ul class=b><li>c<li>d</ul></script>',
        ];
        yield 'type in another spelling' => [
            '<SCRIPT TYPE=" Text/HTML "><b class="a">b</b></SCRIPT>',
            '<SCRIPT TYPE=" Text/HTML "><b class=a>b</b></SCRIPT>',
        ];
        yield 'end of the script is no end of a paragraph' => [
            '<script type="text/html"><p>a</p></script>',
            '<script type=text/html><p>a</p></script>',
        ];
        yield 'script within a comment' => [
            '<script type="text/html"><!-- <script>  a  </script> -->  <b>  c</b></script>',
            '<script type=text/html><!-- <script>  a  </script> --> <b> c</b></script>',
        ];
        yield 'nothing' => [
            '<script type="text/html"></script>  <b>a</b>',
            '<script type=text/html></script> <b>a</b>',
        ];
        yield 'JavaScript' => ['<script>a = "<b  >  c";</script>', '<script>a = "<b  >  c";</script>'];
        yield 'module' => [
            '<script type=module>a = "<b  >  c";</script>',
            '<script type=module>a = "<b  >  c";</script>',
        ];
        yield 'data' => [
            '<script type=application/ld+json>{"a":  "<b  >"}</script>',
            '<script type=application/ld+json>{"a":  "<b  >"}</script>',
        ];
        yield 'second type' => [
            '<script type=module type=text/html>a  b</script>',
            '<script type=module>a  b</script>',
        ];
        yield 'text field' => [
            '<textarea type=text/html>a  b</textarea>',
            '<textarea type=text/html>a  b</textarea>',
        ];
    }

    /**
     * Attributes and the whitespace next to blocks stay without an option
     *
     * @return void
     */
    public function testChangesNothingByDefault(): void
    {
        $html = '<form method=get class=" a  b" id> <input disabled=disabled> </form>';

        self::assertSame($html, new Html()->shrink($html));
    }
}
