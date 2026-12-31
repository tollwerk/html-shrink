# Anweisungen für KI-Agenten

Dieses Projekt folgt den [tollwerk guidelines](https://code.tollwerk.net/tollwerk/guidelines). Sie sind verbindlich für Menschen und KI-Agenten. Vor jeder Änderung lesen; in PHP-Projekten liegen sie nach `composer install` auch in `vendor/tollwerk/guidelines/guidelines/`.

## Profile

Dieses Projekt übernimmt die Basis der guidelines und diese Profile, wie in `guidelines.json` eingestellt:

- `php`
- `php-library`

## Über dieses Projekt

`tollwerk/html-shrink` verkleinert HTML, ohne Bindung an ein Framework und ohne Abhängigkeit. Verwendung und Verhalten beschreibt die [README.md](README.md), das Verhalten im Einzelnen legen die Docblocks der Klassen in `src/` und ihre Tests fest. README, Changelog, Code und Commit-Nachrichten sind Englisch, diese Datei ist Deutsch. Die Prüfungen laufen mit `composer check`.

## Regeln dieses Projekts

- **Docblocks:** `@category Tollwerk`, `@package Tollwerk\HtmlShrink`, `@author Joschi Kuphal <joschi@tollwerk.de>`, `@copyright 2026 tollwerk GmbH, Joschi Kuphal`, Lizenz MIT.
- **Kern für die Mutationstests** ist der ganze Namensraum `Tollwerk\HtmlShrink`.
- **Keine Abhängigkeit zur Laufzeit** außer PHP selbst.
- **`Html` liest das HTML einmal von vorn nach hinten,** ohne Baum und ohne regulären Ausdruck, der über mehr als einen Text, ein Tag oder einen Kommentar reicht. Ein Baum schriebe das HTML um, und ein Ausdruck über das ganze Dokument gibt bei großen oder ungültigen Seiten auf.
- **`Sourceopt` ändert sich nicht.** Die Klasse wiederholt die Ausgabe von `sourceopt` 5.2.1 Zeichen für Zeichen, auch deren Eigenheiten. Verbesserungen gehören nach `Html`.

## Abweichungen von den guidelines

Keine. Eine Abweichung braucht die Freigabe des Maintainers und steht hier mit ihrem Grund.
