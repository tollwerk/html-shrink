# HTML Shrink

`jkphl/html-shrink` shrinks HTML: a string goes in, a smaller string comes out. It works with every framework, or without one, and has no dependencies.

**Status:** in development, no release yet.

## Installation

Requirements: PHP 8.5 or later and Composer.

```sh
composer config repositories.html-shrink vcs git@code.tollwerk.net:joschi-kuphal/html-shrink.git
composer require jkphl/html-shrink:dev-main
```

## Usage

```php
use Jkphl\HtmlShrink\Html;

$html = new Html()->shrink($html);
```

Both classes implement the interface `Shrinker`:

| Class | Use |
| --- | --- |
| `Html` | Shrinks by the rules of HTML. The choice for every new project |
| `Sourceopt` | Repeats the output of the TYPO3 extension `sourceopt` 5.2.1 with `formatHtml = 1`, for a website that leaves the extension behind and must keep its texts as they look |

### `Html`

- **Whitespace:** Runs of whitespace in a text become one space, as a browser shows them. Non-breaking spaces stay.
- **Unchanged:** tags with their attributes, and the content of `pre`, `textarea`, `script`, `style`, `title`, `iframe`, `noembed`, `noframes` and `xmp`.
- **Invalid markup and fragments** stay as they are, apart from the whitespace. The class reads the markup once from start to end and does not build a tree.
- **Limits:** The class does not know the CSS or the tree of the page. Whitespace, never another character, gets lost in
  - a text that shows its line breaks through the CSS property `white-space`,
  - a text within SVG with `xml:space="preserve"`,
  - the rest of a `pre` behind a stray `</pre>` that a browser ignores, such as one in a table cell within the `pre`,
  - the obsolete element `plaintext`.

### Comments

Comments stay by default. With a list, `Html` removes every comment except those whose content begins with one of the strings:

```php
new Html([]);                        // Removes every comment
new Html(['INT_SCRIPT.', ' ###']);   // Keeps the placeholders of TYPO3
```

TYPO3 marks the parts of a page it does not cache with `<!--INT_SCRIPT.…-->`, and the parts of the head and the foot of such a page with `<!-- ###TITLE…### -->` and the like. Kept comments stay byte by byte, so that TYPO3 finds them. A comment stays as well if the text around it would become a tag or a character reference without it, and within `pre`.

## Development

```sh
composer install
composer check
```

`composer check` runs every check of the [tollwerk guidelines](https://code.tollwerk.net/tollwerk/guidelines); `composer fix` repairs what tools can repair. The rules for contributions are in [AGENTS.md](AGENTS.md), the changes in [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](LICENSE.md)
