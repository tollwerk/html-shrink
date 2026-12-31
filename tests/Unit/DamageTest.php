<?php

/**
 * Tests that shrinking damages no page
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

use GlobIterator;
use Iterator;
use PHPUnit\Framework\Attributes\CoversNamespace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tollwerk\HtmlShrink\Html;
use Tollwerk\HtmlShrink\Option;
use Tollwerk\HtmlShrink\Tests\Support\Page;
use UnexpectedValueException;

/**
 * Tests that shrinking damages no page
 *
 * Every file in tests/Fixtures/documents and tests/Fixtures/fragments is an example. A new example needs no code.
 *
 * @category  Tollwerk
 * @package   Tollwerk\HtmlShrink
 * @author    Joschi Kuphal <joschi@tollwerk.de>
 * @copyright 2026 tollwerk GmbH, Joschi Kuphal
 * @license   https://spdx.org/licenses/MIT.html MIT
 * @link      https://github.com/tollwerk/html-shrink
 */
#[CoversNamespace('Tollwerk\\HtmlShrink')]
final class DamageTest extends TestCase
{
    /**
     * Pages around a fragment, because a fragment does not know its place
     *
     * @var array<string, non-empty-string>
     */
    private const array PAGES = [
        'alone' => '%s',
        'text' => '<!DOCTYPE html><title>a</title><div>before%safter</div>',
        'text without a doctype' => '<div>before%safter</div>',
        'inline' => '<!DOCTYPE html><p>before <span>%s</span> after</p>',
        'list' => '<!DOCTYPE html><ul><li>before</li>%s<li>after</li></ul>',
        'table' => '<!DOCTYPE html><table><thead><tr><th>before</th></tr></thead>%s<tr><td>after</td></tr></table>',
        'head' => '<!DOCTYPE html><html><head><title>before</title>%s</head><body>after</body></html>',
    ];

    /**
     * A browser reads the same page before and after, the markup never grows, and a second time changes nothing
     *
     * @param string $page Page, with a placeholder for the example
     * @param string $html Example
     *
     * @return void
     */
    #[DataProvider('provideExamples')]
    public function testKeepsThePage(string $page, string $html): void
    {
        $shrinker = new Html();
        $shrunk = $shrinker->shrink($html);

        self::assertSame(
            new Page(\sprintf($page, $html))->outline(),
            new Page(\sprintf($page, $shrunk))->outline(),
        );
        self::assertLessThanOrEqual(\strlen($html), \strlen($shrunk));
        self::assertSame($shrunk, $shrinker->shrink($shrunk));
    }

    /**
     * Without the whitespace next to blocks, a browser reads the same page except for that whitespace
     *
     * @param string $page Page, with a placeholder for the example
     * @param string $html Example
     *
     * @return void
     */
    #[DataProvider('provideExamplesAtTheirPlace')]
    public function testKeepsThePageWithoutBlockWhitespace(string $page, string $html): void
    {
        $shrinker = new Html(options: [Option::BlockWhitespace]);
        $shrunk = $shrinker->shrink($html);

        self::assertSame(
            new Page(\sprintf($page, $html))->outline(false),
            new Page(\sprintf($page, $shrunk))->outline(false),
        );
        self::assertLessThanOrEqual(\strlen(new Html()->shrink($html)), \strlen($shrunk));
        self::assertSame($shrunk, $shrinker->shrink($shrunk));
    }

    /**
     * Provide every example, a fragment within every page
     *
     * @return Iterator<string, array{string, string}>
     *
     * @throws UnexpectedValueException The folder cannot be read
     */
    public static function provideExamples(): Iterator
    {
        foreach (self::read('documents') as $name => $html) {
            yield $name => ['%s', $html];
        }

        foreach (self::read('fragments') as $name => $html) {
            foreach (self::PAGES as $place => $page) {
                yield $name . ', ' . $place => [$page, $html];
            }
        }
    }

    /**
     * Provide every example, but parts of a table only within a table, because a browser ignores their tags elsewhere
     *
     * @return Iterator<string, array{string, string}>
     *
     * @throws UnexpectedValueException The folder cannot be read
     */
    public static function provideExamplesAtTheirPlace(): Iterator
    {
        foreach (self::provideExamples() as $name => $example) {
            if (str_contains($name, 'table-rows') && !str_ends_with($name, ', table')) {
                continue;
            }

            yield $name => $example;
        }
    }

    /**
     * The comparison notices damage
     *
     * @param string $html    Markup
     * @param string $damaged Damaged markup
     *
     * @return void
     */
    #[DataProvider('provideDamage')]
    public function testNoticesDamage(string $html, string $damaged): void
    {
        self::assertNotSame(new Page($html)->outline(), new Page($damaged)->outline());
    }

    /**
     * Provide markup and damaged markup
     *
     * @return Iterator<string, array{string, string}>
     */
    public static function provideDamage(): Iterator
    {
        yield 'lost space' => ['<b>a</b> <b>b</b>', '<b>a</b><b>b</b>'];
        yield 'line break in pre' => ["<pre>a\nb</pre>", '<pre>a b</pre>'];
        yield 'text that moves into a paragraph' => ['<span><p>a</p></span>b', '<span><p>a</span>b'];
        yield 'slash that joins a value' => ['<img src="a"/>', '<img src=a/>'];
        yield 'lost comment' => ['a<!-- b -->', 'a'];
    }

    /**
     * Read the examples of a folder
     *
     * @param string $folder Folder
     *
     * @return Iterator<string, string> Markup by the name of the file
     *
     * @throws UnexpectedValueException The folder cannot be read
     */
    private static function read(string $folder): Iterator
    {
        foreach (new GlobIterator(__DIR__ . '/../Fixtures/' . $folder . '/*.html') as $file) {
            yield $folder . '/' . basename((string) $file) => (string) file_get_contents((string) $file);
        }
    }
}
