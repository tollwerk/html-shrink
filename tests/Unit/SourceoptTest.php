<?php

/**
 * Tests of the behaviour of sourceopt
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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tollwerk\HtmlShrink\Sourceopt;

/**
 * Tests of the behaviour of sourceopt
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversClass(Sourceopt::class)]
final class SourceoptTest extends TestCase
{
    /**
     * Markup shrinks as sourceopt 5.2.1 shrinks it
     *
     * @param string $html     Markup
     * @param string $expected Output of sourceopt 5.2.1
     *
     * @return void
     */
    #[DataProvider('provideMarkup')]
    public function testShrinks(string $html, string $expected): void
    {
        self::assertSame($expected, (new Sourceopt())->shrink($html));
    }

    /**
     * Provide markup and the output of sourceopt 5.2.1
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideMarkup(): Iterator
    {
        yield 'nothing' => [
            '',
            '',
        ];
        yield 'line break in a text' => [
            "one\ntwo",
            'onetwo',
        ];
        yield 'indented line break in a text' => [
            "one\n  two",
            'one two',
        ];
        yield 'line breaks of other systems' => [
            "one\r\ntwo\rthree",
            'onetwothree',
        ];
        yield 'whitespace between tags' => [
            "<ul>\n\t<li>a</li>\n</ul>\n",
            '<ul> <li>a</li> </ul>',
        ];
        yield 'whitespace within a tag' => [
            "<a\n  id=\"x\"\n  title=\"a  b\">c</a>",
            '<a id="x" title="a b">c</a>',
        ];
        yield 'non-breaking spaces' => [
            "a\u{00A0}\u{00A0}b\u{00A0}\nc",
            "a b\u{00A0}c",
        ];
        yield 'line separators' => [
            "a\u{2028}\u{2028}b",
            'a b',
        ];
        yield 'void elements' => [
            '<img src="a" /><br /><hr class="b"/><path d="c" /><input \\/>',
            '<img src="a"><br /><hr class="b"><path d="c" /><input \\>',
        ];
        yield 'comment' => [
            "<p>a</p><!-- b\n  c -->d",
            "<p>a</p> <!-- b\n  c -->d",
        ];
        yield 'several comments' => [
            '<b>a</b><!-- c -->d<!-- e -->',
            '<b>a</b> <!-- c -->d<!-- e -->',
        ];
        yield 'elements that keep their whitespace' => [
            "a<pre>b\n  c</pre>d<textarea>e\n  f</textarea>g<STYLE>h\n  i</STYLE>j<script>k\n  l</script>  m  n",
            "a<pre>b\n  c</pre>d<textarea>e\n  f</textarea>g<STYLE>h\n  i</STYLE>j<script>k\n  l</script> m n",
        ];
        yield 'whitespace at the end of protected lines' => [
            "<pre>a  \n\n\nb \n</pre> ",
            " <pre>a\nb\n</pre>",
        ];
        yield 'less-than sign in a text' => [
            'a  < b  <3',
            'a < b <3',
        ];
        yield 'less-than sign in a long value' => [
            "<p>a\n b</p><!-- c --><meta content=\"Eine Beschreibung mit Herz <3\">\n<p>d  e</p>  \n<!-- f -->",
            "<p>a\n b</p>\n<!-- c --><meta content=\"Eine Beschreibung mit Herz <3\">\n<p>d  e</p>\n<!-- f -->",
        ];
    }
}
