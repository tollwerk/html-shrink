# Changelog

All notable changes to this project are documented in this file. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses [semantic versions](https://semver.org/).

## Unreleased

- `Html` shrinks whitespace by the rules of HTML, and removes comments on request, except those that begin with given strings.
- `Html` reads a script to its end as a browser does: Behind `<!--` in a script, a script tag and its end tag are text.
- `Html` lets an element such as `<title/>` within SVG close itself, so that a `pre` behind it keeps its whitespace.
- `Sourceopt` repeats the output of the TYPO3 extension `sourceopt` 5.2.1 with `formatHtml = 1`.
