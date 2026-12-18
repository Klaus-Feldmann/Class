# Extension:Class 0.2.0-beta

Class ergänzt MediaWiki um ein eigenständiges System zur Klassifizierung von Seiten, Vorlagen und Dateien **zusätzlich zur Kategorisierung**. Die Klassen entsprechen im Funktionsumfang weitgehend den MediaWiki-Kategorien, bleiben von diesen jedoch unabhängig. So kann eine Seite zugleich Kategorien und Klassen angehören, auch wenn Bezeichnungen übereinstimmen.

## Funktionen

- Eigener, konfigurierbarer Namensraum (standardmäßig Klasse bzw. Class).
- Klassenzuordnung durch Wikitext, Vorlagen und optional VisualEditor; Sortierschlüssel wie bei Kategorien.
- Oberklassen, Unterklassen, Einträge und Dateien mit unabhängiger Seitennavigation.
- Integrierter, auf- und einklappbarer **Klassenbaum (Einordnungsbaum)** mit direkter Mitgliederanzahl und verzögertem Laden der Zweige. Eine separate CategoryTree-Installation ist nicht erforderlich.
- Class berechnet und zeigt auch die **Hierarchie der nativen MediaWiki-Kategorien** an: an den Kategorien einer Seite können deren Oberkategorien aufgeklappt werden. Die vorhandenen Kategorien, deren gespeicherte Zähler und die Darstellung von CategoryTree werden nicht verändert.
- Eindeutige Zählung direkter Mitglieder ohne Mitzählen des übergeordneten Knotens. Nicht vollständig ermittelbare Zählungen werden ausgelassen.
- Strukturierte, lesende API für Klassen und Kategorien sowie optionaler Knotenzusatz für SWS.

## Einrichtung

MediaWiki 1.47.0, getestet mit Vector 2022 und kurzen Artikel-URLs. Erweiterung nach `extensions/Class` entpacken und in LocalSettings.php laden:

```php
wfLoadExtension( 'Class' );
```

Anschließend im MediaWiki-Hauptverzeichnis:

```sh
php maintenance/run.php update --quick
```

Die Namensraum-IDs 7490/7491 müssen frei sein. Die ID nur vor erstmaliger Nutzung konfigurieren. Die Anzeige lässt sich beispielsweise auf Einordnung umstellen (siehe [englische Dokumentation](README.md#installation)).

Eine Klassenzuordnung erfolgt z. B. mit `[[Klasse:Forschungsmaterial]]`, eine Kategorisierung wie gehabt mit `[[Kategorie:Geographie]]`. Für konfigurierte Namensräume gilt deren eigener Präfix, bei AufEinWort `[[Einordnung:…]]`. Der Klassenbaum entsteht durch Zuordnungen von Klassen zu Oberklassen.

## Zusammenarbeit mit anderen Erweiterungen

SWS kann Feldwerte als Knotenzusatz liefern; UAI kann die Klassen- und Kategorienstruktur lesend abfragen. Class, SWS und UAI sind unabhängig voneinander installierbar. Auch CategoryTree, Scribunto und VisualEditor sind keine Voraussetzung für Class.

## Stand der Erprobung

Lokale Funktionstests mit MediaWiki 1.47.0 sowie Nutzung in der Produktionsumgebung AufEinWort. Die jüngste Sichtprüfung der Baumdarstellung ist bestanden. Die Beta-Version ist zur weiteren Erprobung in anderen Installationen bestimmt. Die Unterstützung komplexer dynamischer Linksyntax, formatierter Sortierschlüssel und nicht kurzer Artikel-URLs ist noch nicht umfassend geprüft.

[Installation / Konfiguration](README.md) · [API](Class-Read-API.md) · [Entwicklungsgeschichte](DEVELOPMENT-HISTORY.md)

Softwaredesign: Klaus Feldmann / AufEinWort. Programmierung: ChatGPT / Sophos.

License / Lizenz: [GPL-2.0-or-later](COPYING).
