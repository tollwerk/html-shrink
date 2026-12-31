<?php

/**
 * Tests of optional tags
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
 * Tests of optional tags
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class OptionalTagsTest extends TestCase
{
    /**
     * Tags go where HTML does not need them, and stay elsewhere
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideTagsOfTheDocument')]
    #[DataProvider('provideTagsOfTexts')]
    #[DataProvider('provideTagsOfParagraphs')]
    #[DataProvider('provideTagsOfTables')]
    #[DataProvider('provideTagsInOtherElements')]
    public function testRemovesOptionalTags(string $html, string $expected): void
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
    public static function provideTagsOfTheDocument(): Iterator
    {
        yield 'document' => [
            '<!DOCTYPE html><html><head><title>a</title></head><body><p>b</p></body></html>',
            '<!DOCTYPE html><title>a</title></head><body><p>b</p></body></html>',
        ];
        yield 'tags of the document with attributes' => [
            '<!DOCTYPE html><html lang="a"><head><title>b</title></head><body id="c">d',
            '<!DOCTYPE html><html lang=a><title>b</title></head><body id=c>d',
        ];
        yield 'noscript behind the head' => [
            '<!DOCTYPE html><head></head><noscript><p>a</p></noscript><ul><li>b</li></ul>',
            '<!DOCTYPE html></head><noscript><p>a</p></noscript><ul><li>b</ul>',
        ];
        yield 'script behind the head' => [
            '<!DOCTYPE html><head></head><script></script><body><script></script>',
            '<!DOCTYPE html></head><script></script><body><script></script>',
        ];
        yield 'end of the body in the head' => [
            '<!DOCTYPE html><head></body><body><ul><li>a</li></ul>',
            '<!DOCTYPE html><head></body><body><ul><li>a</li></ul>',
        ];
        yield 'text in the head' => [
            '<!DOCTYPE html><head>a<ul><li>b</li></ul>',
            '<!DOCTYPE html><head>a<ul><li>b</ul>',
        ];
        yield 'document without a doctype' => [
            '<html><head><title>a</title></head><body>b',
            '<html><title>a</title></head><body>b',
        ];
        yield 'head without content' => [
            '<!DOCTYPE html><html><head></head><body>a',
            '<!DOCTYPE html></head><body>a',
        ];
        yield 'body that begins with a script' => [
            '<!DOCTYPE html><head><title>a</title></head><body><script></script>',
            '<!DOCTYPE html><title>a</title></head><body><script></script>',
        ];
        yield 'head in front of a script' => [
            '<!DOCTYPE html><html lang=a><head class=b></head><script></script>',
            '<!DOCTYPE html><html lang=a><head class=b></head><script></script>',
        ];
        yield 'body that begins with a comment' => [
            '<!DOCTYPE html><html><head></head><body><!-- a -->',
            '<!DOCTYPE html></head><body><!-- a -->',
        ];
        yield 'comment in html' => [
            '<!DOCTYPE html><html><!-- a --><head><!-- b --><title>c</title></head><!-- d --><body>e',
            '<!DOCTYPE html><html><!-- a --><head><!-- b --><title>c</title></head><!-- d --><body>e',
        ];
        yield 'empty body' => [
            '<!DOCTYPE html><html><head><title>a</title></head><body></body></html>',
            '<!DOCTYPE html><title>a</title></head><body></body></html>',
        ];
        yield 'document that ends with a start tag' => ['<!DOCTYPE html><html>', '<!DOCTYPE html><html>'];
        yield 'stray end tag of the head' => [
            '<!DOCTYPE html><html lang=a></head><title>b</title><body><script></script>',
            '<!DOCTYPE html><html lang=a></head><title>b</title><body><script></script>',
        ];
    }

    /**
     * Provide lists and descriptions, and what is left of them
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTagsOfTexts(): Iterator
    {
        yield 'list' => ['<ul><li>a</li><li><b>b</b></li></ul>', '<ul><li>a<li><b>b</b></ul>'];
        yield 'list items with whitespace between them' => [
            '<ul><li>a</li> <li>b</li> </ul>',
            '<ul><li>a</li> <li>b</li> </ul>',
        ];
        yield 'list items of a fragment' => ['<li>a</li><li>b</li>', '<li>a<li>b</li>'];
        yield 'end of a list in a fragment' => ['<li>a</li></ul>', '<li>a</li></ul>'];
        yield 'list in a list' => ['<ul><li>a<ol><li>b</li></ol></li></ul>', '<ul><li>a<ol><li>b</ol></ul>'];
        yield 'descriptions' => ['<dl><dt>a</dt><dt>b</dt><dd>c</dd><dd>d</dd></dl>', '<dl><dt>a<dt>b<dd>c<dd>d</dl>'];
        yield 'groups of descriptions' => [
            '<dl><div><dt>a</dt><dd>b</dd></div><div><dt>c</dt></div></dl>',
            '<dl><div><dt>a<dd>b</div><div><dt>c</dt></div></dl>',
        ];
        yield 'descriptions in another element' => [
            '<div><dt>a</dt><dd>b</dd></div>',
            '<div><dt>a</dt><dd>b</dd></div>',
        ];
    }

    /**
     * Provide paragraphs and headings, and what is left of them
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTagsOfParagraphs(): Iterator
    {
        yield 'elements that text browsers do not know' => [
            '<div><details><p>a</p></details><p>b</p><section><p>c</p></section></div>',
            '<div><details><p>a</p></details><p>b</p><section><p>c</p></section></div>',
        ];
        yield 'paragraphs' => ['<div><p>a</p><p>b</p><ul></ul><p>c</p></div>', '<div><p>a<p>b<ul></ul><p>c</div>'];
        yield 'headings' => [
            '<h1>a</h1><h2>b</h2><ul><li>c</li></ul>',
            '<h1>a</h1><h2>b</h2><ul><li>c</ul>',
        ];
        yield 'list items without end tags' => [
            '<div><ul><li><p>a<li>b</ul><p>c</p></div>',
            '<div><ul><li><p>a<li>b</ul><p>c</div>',
        ];
        yield 'paragraph in front of a text' => ['<div><p>a</p>b</div>', '<div><p>a</p>b</div>'];
        yield 'paragraph at the end of a phrase' => [
            '<span><p>a</p></span><a><p>b</p></a><x-y><p>c</p></x-y><noscript><p>d</p></noscript>',
            '<span><p>a</p></span><a><p>b</p></a><x-y><p>c</p></x-y><noscript><p>d</p></noscript>',
        ];
        yield 'paragraphs within a phrase' => ['<a><p>a</p><p>b</p></a>', '<a><p>a<p>b</p></a>'];
        yield 'paragraph in front of a comment' => ['<div><p>a</p><!-- b --></div>', '<div><p>a</p><!-- b --></div>'];
        yield 'paragraph in front of a form' => [
            '<div><p>a</p><form></form></div>',
            '<div><p>a</p><form></form></div>',
        ];
        yield 'paragraph in front of a table' => [
            '<!DOCTYPE html><div><p>a</p><table></table></div>',
            '<!DOCTYPE html><div><p>a<table></table></div>',
        ];
        yield 'paragraph in front of a table on a page without a doctype' => [
            '<div><p>a</p><table></table></div>',
            '<div><p>a</p><table></table></div>',
        ];
        yield 'paragraph in front of a table with an old doctype' => [
            '<!DOCTYPE html PUBLIC "a"><div><p>a</p><table></table></div>',
            '<!DOCTYPE html PUBLIC "a"><div><p>a</p><table></table></div>',
        ];
        yield 'paragraph around a table on a page without a doctype' => [
            '<div><p>a<table></table></p><p>b</p></div>',
            '<div><p>a<table></table></p><p>b</p></div>',
        ];
        yield 'paragraph that a block closes' => [
            '<div><p>a<div>b</div></p><p>c</p></div>',
            '<div><p>a<div>b</div></p><p>c</div>',
        ];
    }

    /**
     * Provide tables, ruby, select and other elements with parts, and what is left of them
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTagsOfTables(): Iterator
    {
        yield 'ruby' => ['<ruby>a<rp>(</rp><rt>b</rt><rp>)</rp></ruby>', '<ruby>a<rp>(<rt>b<rp>)</ruby>'];
        yield 'ruby in a fragment' => ['<rt>a</rt><rp>b</rp>', '<rt>a</rt><rp>b</rp>'];
        yield 'select' => [
            '<select><optgroup label="a"><option>b</option></optgroup><optgroup label="c"></optgroup><hr>'
                . '<option>d</option></select>',
            '<select><optgroup label=a><option>b<optgroup label=c><hr><option>d</select>',
        ];
        yield 'datalist' => [
            '<datalist><option>a</option><option>b</option></datalist>',
            '<datalist><option>a<option>b</datalist>',
        ];
        yield 'table' => [
            '<table><caption>a</caption><colgroup><col></colgroup><thead><tr><th>b</th><td>c</td></tr>'
                . '</thead><tbody><tr><td>d</td></tr></tbody><tfoot><tr><td>e</td></tr></tfoot></table>',
            '<table><caption>a<col><thead><tr><th>b<td>c<tbody><tr><td>d<tfoot><tr><td>e</table>',
        ];
        yield 'start tags in a table' => [
            '<table><colgroup><col></colgroup><tbody><tr><td>a</td></tr></tbody></table>',
            '<table><col><tr><td>a</table>',
        ];
        yield 'two of a kind in a table' => [
            '<table><colgroup><col></colgroup><colgroup><col></colgroup><tbody><tr></tr></tbody><tbody><tr>'
                . '</tr></tbody></table>',
            '<table><col><colgroup><col><tr><tbody><tr></table>',
        ];
        yield 'table without a body' => [
            '<table><tr><td>a</td></tr><tr><td>b</td></tr></table>',
            '<table><tr><td>a<tr><td>b</table>',
        ];
        yield 'head of a table in front of a row' => [
            '<table><thead><tr><th>a</thead><tr><td>b</table>',
            '<table><thead><tr><th>a</thead><tr><td>b</table>',
        ];
        yield 'body of a table in a fragment' => ['<tbody><tr><td>a</td></tr></tbody>', '<tbody><tr><td>a</tbody>'];
        yield 'body behind a head without an end tag' => [
            '<table><thead><tr><th>a<tbody><tr><td>b</table>',
            '<table><thead><tr><th>a<tbody><tr><td>b</table>',
        ];
        yield 'table without end tags' => [
            '<table><caption>a<col><tr><td><ul><li>b<td>c<tr><td>d</table><ul><li>e</li></ul>',
            '<table><caption>a<col><tr><td><ul><li>b<td>c<tr><td>d</table><ul><li>e</li></ul>',
        ];
        yield 'table with paragraphs and without end tags' => [
            '<table><tr><td><p>b<td>c<tr><td>d</table><ul><li>e</li></ul>',
            '<table><tr><td><p>b<td>c<tr><td>d</table><ul><li>e</ul>',
        ];
        yield 'caption and columns without end tags' => [
            '<table><caption>a<colgroup><col><tbody><tr><td>b</table><ul><li>c</li></ul>',
            '<table><caption>a<colgroup><col><tbody><tr><td>b</table><ul><li>c</ul>',
        ];
        yield 'script in a table' => [
            '<table><script></script><tr><td>a</td></tr></table>',
            '<table><script></script><tr><td>a</table>',
        ];
    }

    /**
     * Provide elements in other elements and what is left of them
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTagsInOtherElements(): Iterator
    {
        yield 'line in a datalist' => [
            '<datalist><option>a</option><hr></datalist>',
            '<datalist><option>a</option><hr></datalist>',
        ];
        yield 'SVG that closes itself' => [
            '<svg/><ul><li>a</li></ul>',
            '<svg/><ul><li>a</ul>',
        ];
        yield 'template in a select' => [
            '<select><option>a</select><template><select></select></template><ul><li>a</li></ul>',
            '<select><option>a</select><template><select></select></template><ul><li>a</ul>',
        ];
        yield 'table in a table' => [
            '<table><tr><td><table><tr><td>a</td></tr></table></td></tr></table>',
            '<table><tr><td><table><tr><td>a</table></table>',
        ];
        yield 'HTML in SVG' => [
            '<svg><foreignObject><ul><li>a</li></ul></foreignObject></svg><ul><li>b</li></ul>',
            '<svg><foreignObject><ul><li>a</ul></foreignObject></svg><ul><li>b</ul>',
        ];
        yield 'template' => [
            '<template><tr><td>a</td></tr></template><ul><li>b</li></ul>',
            '<template><tr><td>a</tr></template><ul><li>b</ul>',
        ];
        yield 'end of an element in front of a fragment' => [
            '</main></div><ul><li>a</li></ul>',
            '</main></div><ul><li>a</ul>',
        ];
    }

    /**
     * Every tag stays behind markup whose elements a browser moves
     *
     * @param string $html Markup
     *
     * @return void
     */
    #[DataProvider('provideIrregularMarkup')]
    public function testKeepsTagsBehindIrregularMarkup(string $html): void
    {
        $html .= '<ul><li>a</li></ul>';

        self::assertSame($html, new Html()->shrink($html));
    }

    /**
     * Provide markup with elements that a browser moves
     *
     * @return Iterator<string, array{string}>
     */
    public static function provideIrregularMarkup(): Iterator
    {
        yield 'element that does not end' => ['<ul><li><b>a</li></ul>'];
        yield 'end tags in the wrong order' => ['<b><i>a</b></i>'];
        yield 'end tag without an element' => ['<div></section></div>'];
        yield 'link in a link' => ['<a><a></a></a>'];
        yield 'text in a table' => ['<table>a</table>'];
        yield 'text in a row' => ['<table><tr>a</table>'];
        yield 'element in a table' => ['<table><div></div></table>'];
        yield 'part of a table elsewhere' => ['<div><td></td></div>'];
        yield 'heading in a heading' => ['<h1><h2>a</h2></h1>'];
        yield 'list item in a list item' => ['<ul><li><div><li></li></div></li></ul>'];
        yield 'paragraph closed from within' => ['<p><span><div></div></span>'];
        yield 'element of HTML in SVG' => ['<svg><p></p></svg>'];
        yield 'other end tag in SVG' => ['<svg><g></svg>'];
        yield 'html in SVG' => ['<svg><html></svg>'];
        yield 'element in a select' => ['<select><div></div></select>'];
        yield 'text in a group of columns' => ['<table><colgroup>a</table>'];
        yield 'script in a group of columns' => ['<table><colgroup><script></script></table>'];
        yield 'form in a form' => ['<form><form></form></form>'];
        yield 'paragraph in ruby' => ['<ruby><p></p></ruby>'];
        yield 'second body' => ['<div><body></div>'];
        yield 'end of a paragraph in a phrase' => ['<span></p></span>'];
        yield 'more elements than a browser nests' => [str_repeat('<div>', 501)];
    }

    /**
     * The tags of the document that other software looks for go on request
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideTagsForOtherSoftware')]
    public function testRemovesTheTagsOfTheDocument(string $html, string $expected): void
    {
        $shrinker = new Html(options: [Option::DocumentEndTags, Option::BodyStartTag]);

        self::assertSame($expected, $shrinker->shrink($html));
        self::assertSame($expected, $shrinker->shrink($expected));
    }

    /**
     * Provide documents and what is left of them without the tags that other software looks for
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTagsForOtherSoftware(): Iterator
    {
        yield 'document' => [
            '<!DOCTYPE html><html><head><title>a</title></head><body><p>b</p></body></html>',
            '<!DOCTYPE html><title>a</title><p>b</p>',
        ];
        yield 'whitespace' => ["<!DOCTYPE html><body>a\n</body>\n</html>\n", '<!DOCTYPE html>a'];
        yield 'attributes' => [
            '<!DOCTYPE html><html lang="a"><head><title>b</title></head><body id="c">d',
            '<!DOCTYPE html><html lang=a><title>b</title><body id=c>d',
        ];
        yield 'without a doctype' => ['<html><head><title>a</title></head><body>b', '<html><title>a</title>b'];
        yield 'head without content' => ['<!DOCTYPE html><html><head></head><body>a', '<!DOCTYPE html>a'];
        yield 'body without content' => [
            '<!DOCTYPE html><html><head><title>a</title></head><body></body></html>',
            '<!DOCTYPE html><title>a</title>',
        ];
        yield 'body that begins with a script' => [
            '<!DOCTYPE html><head><title>a</title></head><body><script></script>',
            '<!DOCTYPE html><title>a</title><body><script></script>',
        ];
        yield 'body that begins with a comment' => [
            '<!DOCTYPE html><html><head></head><body><!-- a -->',
            '<!DOCTYPE html><body><!-- a -->',
        ];
        yield 'end of a fragment' => ['a</div></body></html>', 'a</div>'];
        yield 'comment behind the body' => ['a</body><!-- b --></html>', 'a</body><!-- b -->'];
        yield 'text behind the body' => ['a</body><p>b', 'a</body><p>b'];
    }

    /**
     * The end tags of the document and the start tag of its body go independently
     *
     * @return void
     */
    public function testRemovesTheTagsOfTheDocumentIndependently(): void
    {
        $html = '<!DOCTYPE html><html><head><title>a</title></head><body><p>b</p></body></html>';

        self::assertSame(
            '<!DOCTYPE html><title>a</title><body><p>b</p>',
            new Html(options: [Option::DocumentEndTags])->shrink($html),
        );
        self::assertSame(
            '<!DOCTYPE html><title>a</title></head><p>b</p></body></html>',
            new Html(options: [Option::BodyStartTag])->shrink($html),
        );
    }
}
