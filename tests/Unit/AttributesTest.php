<?php

/**
 * Tests of the form of tags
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
 * Tests of the form of tags
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class AttributesTest extends TestCase
{
    /**
     * A tag gets its shortest form with the same attributes
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideTags')]
    public function testShortensTags(string $html, string $expected): void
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
    public static function provideTags(): Iterator
    {
        yield 'quotes' => ['<a class="b" id=\'c\' href="/d/">', '<a class=b id=c href=/d/>'];
        yield 'space in a value' => ['<a class="b c">', '<a class="b c">'];
        yield 'equals sign in a value' => ['<a href="?b=c">', '<a href="?b=c">'];
        yield 'backtick in a value' => ['<a id="`">', '<a id="`">'];
        yield 'less-than sign in a value' => ['<a id="<">', '<a id="<">'];
        yield 'quotes with double quotes in it' => ['<a id=\'b"c\'>', '<a id=\'b"c\'>'];
        yield 'references to double quotes' => ['<a id="{&quot;b&quot;:&#34;c&#x22;}">', '<a id=\'{"b":"c"}\'>'];
        yield 'references to single quotes' => ['<a id=\'b&apos;c&#39;d&#x27;\'>', '<a id="b\'c\'d\'">'];
        yield 'both quotes' => ['<a id="b\'c&quot;d&#034;e">', '<a id=\'b&#39;c"d"e\'>'];
        yield 'as many single quotes as double quotes' => ['<a id=\'b&#39;c"\'>', '<a id="b\'c&#34;">'];
        yield 'empty value' => ['<img alt="">', '<img alt>'];
        yield 'line breaks between attributes' => ["<a\n  id=\"b\"\n  class=\"c\"\n>", '<a id=b class=c>'];
        yield 'no space between attributes' => ['<a id="b"class="c">', '<a id=b class=c>'];
        yield 'attribute twice' => ['<a id="b" ID="c" class="d">', '<a id=b class=d>'];
        yield 'value without quotes that would need some' => ['<a id=b"c>', '<a id=b"c>'];
        yield 'void element that closes itself' => [
            '<br/><img src="a"/><input value="b" />',
            '<br><img src=a><input value=b>',
        ];
        yield 'other element that closes itself' => ['<div/>', '<div/>'];
        yield 'value that ends with a slash' => ['<a href=/b/><a href="/b/"/>', '<a href=/b/><a href=/b/ />'];
        yield 'element of SVG that closes itself' => [
            '<svg><path d="M0"/><path d="M0 0"/><g/></svg>',
            '<svg><path d=M0 /><path d="M0 0"/><g/></svg>',
        ];
        yield 'void element within SVG' => ['<svg><link/></svg>', '<svg><link/></svg>'];
        yield 'image within SVG' => ['<svg><img/></svg>', '<svg><img></svg>'];
        yield 'SVG that closes itself' => ['<svg/><title/>a  b</title>', '<svg/><title/>a  b</title>'];
        yield 'MathML that closes itself' => ['<math><mi/><title/></math>a  b', '<math><mi/><title/></math>a b'];
        yield 'ampersand in an address' => ['<a href="?a=1&amp;b=2&amp;c">', '<a href="?a=1&b=2&amp;c">'];
        yield 'ampersand in front of a character reference' => [
            '<a href="?a&amp;copy;&amp;lt=1&amp;#65;">',
            '<a href="?a&amp;copy;&lt=1&amp;#65;">',
        ];
        yield 'ampersands at the end' => ['<a id="b&amp;&amp;">', '<a id=b&&>'];
        yield 'ampersand in a text' => [
            '<p>a &amp; b&amp;c &amp;lt; &amp;#65; d&amp;',
            '<p>a & b&amp;c &amp;lt; &amp;#65; d&amp;',
        ];
        yield 'CDATA in SVG' => [
            '<svg><![CDATA[a  > &amp;  b]]>c  d</svg>',
            '<svg><![CDATA[a  > &amp;  b]]>c d</svg>',
        ];
        yield 'styles and scripts in attributes' => [
            '<a style="color:  red;" onclick="b( 1 )">',
            '<a style="color:  red;" onclick="b( 1 )">',
        ];
    }

    /**
     * The quotes stay on request
     *
     * @return void
     */
    public function testKeepsQuotes(): void
    {
        self::assertSame(
            '<a id="b" class="c" title=d rel>',
            new Html(options: [Option::KeepQuotes])->shrink('<a  id="b" class=\'c\' title=d rel="">'),
        );
    }
}
