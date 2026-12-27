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

A browser reads the same elements, attributes and texts before and after, except for whitespace that it does not show.

- **Whitespace:** Runs of whitespace in a text become one space. The space goes in the `head`, at the edges of the `body`, between the parts of a `select` and at the edges of its options. Non-breaking spaces stay.
- **Tags:** The [optional tags](https://html.spec.whatwg.org/multipage/syntax.html#optional-tags) of HTML go, unless whitespace next to them makes them necessary. `</p>` also stays next to elements that text browsers do not know, such as `section` and `details`, so that the line ends there. `</head>`, `<body>`, `</body>` and `</html>` stay, because other software looks for them.
- **Attributes:** Quotes, empty values, the slash of void elements, repeated attributes and needless whitespace within a tag go. The values stay the same.
- **Character references:** `&amp;` becomes `&` where no character reference can arise.
- **Unchanged:** by default, the content of `pre`, `textarea`, `script`, `style`, `title`, `iframe`, `noembed`, `noframes` and `xmp`, except for tags and character references within `pre`. The class shrinks neither CSS nor JavaScript, also not in attributes.
- **Fragments** can begin and end within any element. The spaces at their edges stay, and so does every tag that depends on the markup around them.
- **Invalid markup** never gets repaired. Behind markup whose elements a browser would move, such as end tags in the wrong order, every tag stays.

The class reads the markup once from start to end and does not build a tree.

Options go further, each with a risk that depends on the page:

```php
use Jkphl\HtmlShrink\Option;

new Html(options: [Option::BlockWhitespace, Option::BooleanAttributes]);
```

| Option | Effect | Risk |
| --- | --- | --- |
| `BlockWhitespace` | Removes the whitespace next to the tags of blocks, list items and parts of tables, and with it most of their end tags. The space between a text and an element that text browsers show in the line, such as `section`, `figure`, `details` and `form`, stays | Elements that CSS shows in a line, such as list items with `inline-block`, move together, and so do words around a block that is hidden |
| `BooleanAttributes` | Shortens `disabled="disabled"` to `disabled` | CSS and JavaScript that look for the value |
| `ClassWhitespace` | Removes needless whitespace in `class` | CSS and JavaScript that compare the whole value |
| `DefaultAttributes` | Removes default values, such as `method="get"` of a form or `type="text/javascript"` of a script, but never the type of an `input` | CSS and JavaScript that look for the attribute |
| `EmptyAttributes` | Removes `class`, `id`, `style`, `dir` and event handlers without a value | CSS and JavaScript that look for the attribute |
| `HtmlScripts` | Shrinks the content of `<script type="text/html">` as a fragment, with the same options | JavaScript that compares the text itself |
| `DocumentEndTags` | Removes `</head>`, `</body>` and `</html>` as well | Software that looks for these tags |
| `BodyStartTag` | Removes `<body>` as well | Software that looks for this tag |
| `KeepQuotes` | Keeps the quotes around values, which can make a page smaller after a compression with Brotli | None |

**Limits:** The class does not know the CSS of the page or the markup around a fragment.

- Whitespace, never another character, gets lost in
  - a text that shows its line breaks through the CSS property `white-space`,
  - a text within SVG with `xml:space="preserve"`,
  - the rest of a `pre` behind a stray `</pre>` that a browser ignores, such as one in a table cell within the `pre`,
  - the obsolete element `plaintext`,
  - the end of the `body`, if a text follows behind `</body>`.
- A fragment that begins with a part of a table, such as `<td>`, must be used within a table.

### Comments

Comments stay by default. With a list, `Html` removes every comment except those whose content begins with one of the strings:

```php
new Html([]);                        // Removes every comment
new Html(['INT_SCRIPT.', ' ###']);   // Keeps the placeholders of TYPO3
```

TYPO3 marks the parts of a page it does not cache with `<!--INT_SCRIPT.…-->`, and the parts of the head and the foot of such a page with `<!-- ###TITLE…### -->` and the like. Kept comments stay byte by byte, so that TYPO3 finds them, and so do the spaces and tags next to them. A comment stays as well if the text around it would become a tag or a character reference without it, and within `pre`.

## Development

```sh
composer install
composer check
```

`composer check` runs every check of the [tollwerk guidelines](https://code.tollwerk.net/tollwerk/guidelines); `composer fix` repairs what tools can repair. The rules for contributions are in [AGENTS.md](AGENTS.md), the changes in [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](LICENSE.md)
