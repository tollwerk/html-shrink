# Plan: kompakterer Output von `Html`

Arbeitsdokument für die Erweiterung von `Html`. Es enthält Beschlüsse, Regeln und offene Schritte. Es wird gelöscht, sobald alles umgesetzt ist und in Docblocks, Tests und README steht.

## Beschlüsse

- **Nur HTML.** Der Inhalt von `script` und `style`, auch JSON, außer HTML in Skripten vom Typ `text/html` mit der Option `HtmlScripts`, sowie die Werte von `style` und `on…` behalten ihren Text. Änderungen an der Schreibweise eines Attributs, etwa an den Anführungszeichen, sind HTML und erlaubt.
- **Fragmente sind ein Normalfall.** Sie dürfen offen beginnen und offen enden.
- **`new Html()` wendet die Stufen A und B an,** die Stufen C und D nur auf Wunsch.
- **Maßstab ist die Größe ohne Kompression.** Eine Option behält die Anführungszeichen für Seiten, die mit Brotli ausgeliefert werden.
- **`</head>`, `<body>`, `</body>` und `</html>` bleiben in der Voreinstellung,** weil andere Software sie sucht, etwa das Admin Panel von TYPO3 oder `tw-base` für strukturierte Daten und Symbole.
- **`lang` bleibt immer,** ebenso `type="text"` an `input`, das viele Stylesheets auswählen.
- **Kein fremder Minifier.** `voku/html-min` 5.0.2 verliert in Fragmenten End-Tags umgebender Elemente, ändert Skripte und entfernt Platzhalter von TYPO3. Die übrigen untersuchten Werkzeuge sind nicht in PHP geschrieben.

## Stufen

| Stufe | Bedingung | Optimierungen |
| --- | --- | --- |
| A | Der DOM bleibt gleich | Anführungszeichen, Leerzeichen innerhalb von Tags, `/` an leeren Elementen, `alt=""` zu `alt`, eindeutiges `&amp;` zu `&`, doppelte Attribute, Attribute an End-Tags, optionale Tags ohne Whitespace dazwischen |
| B | Die Darstellung bleibt gleich | Whitespace in `head`, um `html` und `body` und in `select` |
| C | Elemente haben ihr übliches `display` | Whitespace an den Rändern von Block-Elementen, Listen und Tabellenteilen |
| D | Kein CSS oder JavaScript wählt das Attribut aus | `disabled="disabled"` zu `disabled`, Standardwerte, Leerzeichen in `class`, leere Attribute |

## Regeln für Fragmente

- **Ein Dokument** beginnt mit einem Doctype, `html`, `head` oder `body`, abgesehen von Whitespace und Kommentaren davor. Alles andere ist ein Fragment.
- **Whitespace am Anfang und am Ende** wird zu einem Leerzeichen, verschwindet aber in keiner Stufe.
- **Das Ende des Fragments ist nicht das Ende des Elternelements.** Ein `</p>` oder `</li>` am Ende bleibt.
- **Ein Start-Tag `tbody` oder `colgroup` am Anfang bleibt,** weil das Tag davor unbekannt ist.
- **Ohne Doctype bleibt `</p>` vor `table`,** weil das Fragment auf einer Seite im Quirks-Modus stehen kann.
- **End-Tags ohne Start-Tag und Start-Tags ohne End-Tag bleiben.**
- **Elemente wie `meta` und `link` in einem Fragment** belegen keinen `head`. Der Whitespace um sie bleibt.

## Weitere Regeln

- **Optionale Tags** folgen [Abschnitt 13.1.2.4 der Spezifikation](https://html.spec.whatwg.org/multipage/syntax.html#optional-tags). „Kein weiterer Inhalt im Elternelement“ gilt nur für eine Positivliste von Elternelementen: In `<span><p>a</p></span>b` rutscht der Text `b` sonst in den Absatz.
- **Textbrowser wie Lynx** kennen Elemente wie `section`, `figure` und `details` nicht als Block. Neben ihnen bleiben `</p>` und das Leerzeichen zu einem Text, sonst kleben Wörter zusammen.
- **Falsch verschachteltes Markup** behält alle Tags.
- **Behaltene Kommentare sind unbekannter Inhalt,** denn TYPO3 ersetzt sie später. Whitespace und Tags daneben bleiben.
- **Feste Reihenfolge:** Kommentare, Whitespace, optionale Tags, Schreibweise der Attribute. Ohne sie wandert Whitespace in Listenelemente, und aus `<img src="a"/>` wird die Adresse `a/`.
- **SVG und MathML** behalten den `/` am Ende eines Tags, mit einem Leerzeichen hinter einem Wert ohne Anführungszeichen.
- **Ein Durchlauf ohne Baum:** Ein Stapel offener Elemente liefert den Kontext. Whitespace und verzichtbare Tags warten auf das nächste Token.

## Schritte

- [x] Beispiele in `tests/Fixtures` und Vergleich des DOM vor und nach dem Verkleinern
- [x] `Tokenizer` von `Html` getrennt, bei gleicher Ausgabe
- [x] Freigabe des Enums `Option` mit `BlockWhitespace`, `BooleanAttributes`, `DefaultAttributes`, `EmptyAttributes`, `ClassWhitespace`, `HtmlScripts`, `DocumentEndTags`, `BodyStartTag` und `KeepQuotes`
- [x] Stufe A: Attribute, Schreibweise und optionale Tags, mit `DocumentEndTags`, `BodyStartTag` und `KeepQuotes`
- [x] Stufe B: Whitespace in `head`, um `html` und `body` und in `select`
- [x] Stufe C: Whitespace an Block-Elementen, mit `BlockWhitespace`
- [x] Stufe D: `BooleanAttributes`, `DefaultAttributes`, `EmptyAttributes` und `ClassWhitespace`
- [x] Prüfung mit echten Seiten und Fragmenten, für Stufe C auch mit Bildschirmfotos

## Prüfung mit eigenen Beispielen

Eine Datei in `tests/Fixtures/documents` oder `tests/Fixtures/fragments` genügt, Code ist nicht nötig. `DamageTest` setzt jedes Fragment in mehrere Umgebungen ein, darunter Text, Liste, Tabelle und `head`, und vergleicht den DOM. Echte Beispiele dürfen keine personenbezogenen Daten enthalten.

Der Vergleich erfasst weder CSS noch JavaScript. Whitespace, der nach den Regeln der Stufe B oder mit `BlockWhitespace` verschwinden darf, lässt er außer Acht.
