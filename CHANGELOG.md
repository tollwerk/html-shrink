# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [semantic versions](https://semver.org/).

## Unreleased

## 2.0.0 - 2026-12-31

- **Breaking:** The package is now called `tollwerk/html-shrink` and its namespace `Tollwerk\HtmlShrink`, before `jkphl/html-shrink` and `Jkphl\HtmlShrink`. The behavior stays the same.

## 1.0.0 - 2026-12-27

- `Html` shrinks whitespace by the rules of HTML, and removes comments on request, except those that begin with given strings.
- `Html` removes the tags, quotes and slashes that HTML does not need, repeated attributes, and whitespace that a browser never shows, in documents and in fragments.
- `Option` lets `Html` remove whitespace next to blocks, needless values and attributes, `</head>`, `<body>`, `</body>` and `</html>`, shrink HTML in scripts with the type `text/html`, or keep the quotes around values.
- `Html` reads a script to its end as a browser does: Behind `<!--` in a script, a script tag and its end tag are text.
- `Html` lets an element such as `<title/>` within SVG close itself, so that a `pre` behind it keeps its whitespace.
- `Sourceopt` repeats the output of the TYPO3 extension `sourceopt` 5.2.1 with `formatHtml = 1`.
