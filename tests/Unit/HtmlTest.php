<?php

/**
 * Tests of the rules of HTML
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

use Dom\Element;
use Dom\HTMLDocument;
use Iterator;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tollwerk\HtmlShrink\Html;

/**
 * Tests of the rules of HTML
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class HtmlTest extends TestCase
{
    /**
     * Markup shrinks as expected, and shrinking it again changes nothing
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideMarkup')]
    public function testShrinks(string $html, string $expected): void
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
    public static function provideMarkup(): Iterator
    {
        yield 'nothing' => ['', ''];
        yield 'line break in a text' => ["<p>one\n   two</p>", '<p>one two</p>'];
        yield 'every kind of whitespace' => ["a \t\n\f\rb", 'a b'];
        yield 'whitespace between tags' => ["<ul>\n\t<li>a</li>\n\n</ul>\n", '<ul> <li>a</li> </ul> '];
        yield 'non-breaking spaces' => ["a\u{00A0}\u{00A0}\n b", "a\u{00A0}\u{00A0} b"];
        yield 'attributes' => [
            "<a title=\"x  >\n  y\" class='x  >  y'\n  id=a>b  c</a>",
            "<a title=\"x  >\n  y\" class=\"x  >  y\" id=a>b c</a>",
        ];
        yield 'quote within a value without quotes' => ['<a id=x"y>b  c</a>', '<a id=x"y>b c</a>'];
        yield 'equals sign within a value without quotes' => ['<a id=x="y  >b  c">', '<a id=x="y>b c">'];
        yield 'space around an equals sign' => ['<a title = "x  >  y">b  c', '<a title="x  >  y">b c'];
        yield 'equals sign in front of a name' => ['<a ="x>b  c">', '<a ="x>b c">'];
        yield 'equals sign behind a value' => ['<a id="x"="y>b  c">', '<a id="x"="y>b c">'];
        yield 'slash in front of a name' => ['<a / id="x  >  y">b  c', '<a id="x  >  y">b c'];
        yield 'slash and equals sign in front of a name' => ['<a/="x>b  c">', '<a/="x>b c">'];
        yield 'two equals signs in front of a value' => ['<a =="x  >  y">b  c', '<a =="x  >  y">b c'];
        yield 'space behind an equals sign' => ['<a title= "x  >  y">b  c', '<a title="x  >  y">b c'];
        yield 'value without quotes first' => ['<a id=x title="y  >  z">b  c', '<a id=x title="y  >  z">b c'];
        yield 'empty value in quotes' => ['<a id="">b  c "d"', '<a id>b c "d"'];
        yield 'end tag with an attribute' => ['</p title="x  >  y">b  c', '</p>b c'];
        yield 'empty value' => ['<a id=>b  c</a>', '<a id>b c</a>'];
        yield 'tag without an end' => ['a  b<a id="x  y"  ', 'a b<a id="x  y"  '];
        yield 'value without an end' => ['a  b<a id="x  >  y', 'a b<a id="x  >  y'];
        yield 'name without an end' => ['a  b<a', 'a b<a'];
        yield 'less-than sign in a text' => ['a <  b <3  c <', 'a < b <3 c <'];
        yield 'less-than sign in a value' => ['<meta content="a  <3">b  c', '<meta content="a  <3">b c'];
        yield 'doctype' => ["<!DOCTYPE  html>\n\n<html>", '<!DOCTYPE  html><html>'];
        yield 'processing instruction' => ['<?x  y="z>b  c"', '<?x  y="z>b c"'];
        yield 'end tag without a name' => ['</ x  y="z>b  c"', '</ x  y="z>b c"'];
        yield 'comment' => ["a  <!-- b  >\n  c -->  d", "a <!-- b  >\n  c --> d"];
        yield 'empty comments' => ['<!-->a  b<!--->c  d<!---->e  f', '<!-->a b<!--->c d<!---->e f'];
        yield 'comment with an exclamation mark' => ['<!-- a  b --!>c  d', '<!-- a  b --!>c d'];
        yield 'empty comment with an exclamation mark' => ['<!----!>c  d', '<!----!>c d'];
        yield 'comment that begins with an exclamation mark' => ['<!--!>a  b-->c  d', '<!--!>a  b-->c d'];
        yield 'comment that begins with a dash' => ['<!---!>a  b-->c  d', '<!---!>a  b-->c d'];
        yield 'comment without an end' => ['a  b<!-- c  d -', 'a b<!-- c  d -'];
        yield 'pre' => [
            "a  b<PRE class=x>c  <b>d  e</b>\n\n<!-- </pre> -->  f</PRE\n>g  h",
            "a b<PRE class=x>c  <b>d  e</b>\n\n<!-- </pre> -->  f</PRE>g h",
        ];
        yield 'pre in a pre' => ['<pre>a  <pre>b  </pre>c  </pre>d  e', '<pre>a  <pre>b  </pre>c  </pre>d e'];
        yield 'end of a pre that is not open' => ['</pre><pre>a  b</pre>c  d', '</pre><pre>a  b</pre>c d'];
        yield 'element whose name begins with pre' => ['<preview>a  b</preview>', '<preview>a b</preview>'];
        yield 'raw element in upper case' => ['<SCRIPT>a  b</script>c  d', '<SCRIPT>a  b</script>c d'];
        yield 'end tag right behind the beginning of one' => ['<script></</script>c  d', '<script></</script>c d'];
        yield 'raw element without an end' => ['a  b<script>c  d</scripts>  ', 'a b<script>c  d</scripts>  '];
        foreach (self::scripts() as $name => $script) {
            yield $name => [$script . "\n\n<p>g  h</p>", $script . ' <p>g h</p>'];
        }

        foreach (['script', 'style', 'textarea', 'title', 'iframe', 'noembed', 'noframes', 'xmp'] as $name) {
            yield $name => [
                \sprintf("<%1\$s>a  \n<!-- <pre> </%1\$sx> </b  c</%1\$s >d  e", $name),
                \sprintf("<%1\$s>a  \n<!-- <pre> </%1\$sx> </b  c</%1\$s>d e", $name),
            ];
        }
    }

    /**
     * An element whose content is text ends where a browser sees its end, also within SVG
     *
     * @param string $kept   Markup that stays as it is
     * @param string $shrunk Markup behind it that shrinks
     *
     * @return void
     */
    #[DataProvider('provideTexts')]
    public function testFindsTheEndOfAText(string $kept, string $shrunk): void
    {
        self::assertSame($kept . str_replace('  ', ' ', $shrunk), (new Html())->shrink($kept . $shrunk));
    }

    /**
     * Provide markup that stays and markup behind it that shrinks
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideTexts(): Iterator
    {
        yield 'style with a comment' => ['<style><!-- <style></style>', 'a  b'];
        yield 'title that closes itself' => ['<svg><title/></svg><pre><svg><title>a</title></svg>b  c</pre>', 'd  e'];
        yield 'title with an attribute that closes itself' => ['<svg><g><title id=a /></g>', 'a  b</svg>'];
        yield 'title behind SVG within SVG' => ['<svg><svg></svg><title/>', 'a  b</svg>'];
        yield 'title in SVG with content' => ['<svg><title>a  b</title></svg>', 'c  d'];
        yield 'title with a slash outside of SVG' => ['<svg/><title/>a  <pre>b</title>', 'c  d'];
        yield 'title with a slash within another element' => ['<p><title/>a  b</title>', 'c  d'];
        yield 'title that closes itself behind a stray end tag of SVG' => ['</svg><svg><title/></svg>', 'a  b'];
        yield 'end tag of another element' => ['<textarea></b>a  b</textarea>', 'c  d'];
        yield 'title with a slash behind SVG' => ['<svg></svg><title/>a  b</title>', 'c  d'];
    }

    /**
     * A browser reads the same scripts before and after
     *
     * @return void
     */
    public function testScriptsKeepTheirText(): void
    {
        foreach (self::scripts() as $name => $script) {
            $html = "<!DOCTYPE html><title>a</title>\n\n" . $script . "\n\n<p>g  h</p>";

            self::assertSame(self::readScripts($html), self::readScripts((new Html())->shrink($html)), $name);
            self::assertCount(1, self::readScripts($html), $name);
        }
    }

    /**
     * Comments to remove go, and leave neither a second space nor new markup behind
     *
     * @param string $html     Markup
     * @param string $expected Expected markup
     *
     * @return void
     */
    #[DataProvider('provideComments')]
    public function testRemovesComments(string $html, string $expected): void
    {
        self::assertSame($expected, (new Html(['INT_SCRIPT.', ' ###']))->shrink($html));
    }

    /**
     * Provide markup with comments and what is left of it
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideComments(): Iterator
    {
        yield 'comment' => ["a<!-- b\n -->c", 'ac'];
        yield 'space on both sides' => ["a \n<!-- b --> <!-- c -->\n d", 'a d'];
        yield 'space behind it' => ['a<!-- b --> c', 'a c'];
        yield 'space at the end of a value in front of it' => ['<b id="a "><!-- c --> d', '<b id="a "> d'];
        yield 'empty comments' => ['a<!-->b<!--->c<!---->d<!----!>e', 'abcde'];
        yield 'comment without an end' => ['a<!-- b  c >', 'a<!-- b  c >'];
        yield 'comment without an end that looks like one' => ['a<!--!>', 'a<!--!>'];
        yield 'kept comments' => [
            'a <!--INT_SCRIPT.0f--> b<!-- ###TITLE0f###  -->c<!-- INT_SCRIPT.0f -->d<!--x INT_SCRIPT.-->e',
            'a <!--INT_SCRIPT.0f--> b<!-- ###TITLE0f###  -->cde',
        ];
        yield 'within pre' => ['<pre><!-- a -->b</pre><!-- c -->', '<pre><!-- a -->b</pre>'];
        yield 'text that looks like one' => ['<textarea><!-- a --></textarea>', '<textarea><!-- a --></textarea>'];
        yield 'no new tag' => ['a<<!-- b -->c', 'a<<!-- b -->c'];
        yield 'no new character reference' => ['a&<!-- b -->amp;', 'a&<!-- b -->amp;'];
        yield 'no longer character reference' => ['&#6<!-- b -->5; &Am<!-- b -->p;', '&#6<!-- b -->5; &Am<!-- b -->p;'];
        yield 'after a complete character reference' => ['&amp;<!-- b -->c', '&amp;c'];
        yield 'after a removed comment' => ['a&<!-- b --><!-- c -->lt;', 'a&<!-- b -->lt;'];
    }

    /**
     * An empty list removes every comment
     *
     * @return void
     */
    public function testRemovesEveryComment(): void
    {
        self::assertSame('ab', (new Html([]))->shrink('a<!--INT_SCRIPT.0f-->b'));
    }

    /**
     * Large and broken markup shrinks completely, where an expression could give up
     *
     * @return void
     */
    public function testShrinksLargeMarkup(): void
    {
        $script = '<script>' . str_repeat('a <  b; ', 300_000) . '</script>';

        self::assertSame($script . '<p>a b</p>', (new Html())->shrink($script . "<p>a \n b</p>"));
    }

    /**
     * Scripts that go on behind an end tag, or end at one, by the rules for "<!--" and a script tag within a script
     *
     * @return Iterator<string, string>
     */
    private static function scripts(): Iterator
    {
        yield 'script tags in a comment of a script' => <<<'HTML'
            <script>
            <!--
            document.write('<script src="x.js"></script>');
            // comment
            foo();
            //-->
            </script>
            HTML;
        yield 'script tag in a comment of JSON' => '<script>{"a": "<!-- <script>  b"}</script>  "}</script>';
        yield 'script tags in upper case' => "<SCRIPT><!-- <SCRIPT>  a  </SCRIPT>  b\n//--></SCRIPT>";
        yield 'two script tags in a comment' => '<script><!-- <script>a</script>  <script>b</script>  c --></script>';
        yield 'comment that ends within the inner script' => '<script><!-- <script> --> a  </script>';
        yield 'comment without a script tag' => '<script><!-- a  </script>';
        yield 'script tag in front of the comment' => '<script>"<script>" <!-- a  </script>';
        yield 'comment that ends at once' => '<script><!--> <script> a  </script>';
        yield 'comment that ends with three dashes' => '<script><!-- a ---> <script> b  </script>';
        yield 'element whose name begins with script' => '<script><!-- <scripts> a  </script>';
        yield 'end tag whose name begins with script' => '<script><!-- <script></scripts>  a</script>  b</script>';
    }

    /**
     * Read the text of the scripts of a document, as a browser does
     *
     * @param string $html Document
     *
     * @return list<string|null>
     */
    private static function readScripts(string $html): array
    {
        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        return array_map(
            static fn(Element $script): ?string => $script->textContent,
            array_values(iterator_to_array($document->getElementsByTagName('script'))),
        );
    }
}
