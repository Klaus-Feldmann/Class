# Extension:Class 0.3.0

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

**Bestehende Installationen:** vor dem Dateiaustausch die [Upgrade-Anleitung](UPDATE-0.3.0.de.md) beachten. Von der zuvor veröffentlichten 0.2.0-beta ist eine Datenbankmigration erforderlich.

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

SWS kann Feldwerte als Knotenzusatz liefern; ab SWS 1.0.1 werden schemaerzeugte Einordnungen unabhängig von der Ladereihenfolge erfasst. UAI 0.6.0 kann die Klassen- und Kategorienstruktur lesend abfragen. Class, SWS und UAI sind unabhängig voneinander installierbar. Auch CategoryTree, Scribunto und VisualEditor sind keine Voraussetzung für Class.

## Wartungsberichte

- Spezial:Gewünschte Einordnungen: fehlende Einordnungsseiten mit vorhandenen zugeordneten Seiten, nach Mitgliederzahl.
- Spezial:Verwaiste Einordnungen: vorhandene Einordnungsseiten (keine Weiterleitungen) ohne Mitglieder.

Beide Berichte nutzen den vorhandenen Index und ignorieren verwaiste Zuordnungszeilen ohne Quellseite. Sie ändern keine Zuordnung. Wenn MediaWiki die Berichte für Offline-Aktualisierung konfiguriert hat, siehe [README](README.md#maintenance-reports).

## Stand der Erprobung

Reguläre Veröffentlichung der erprobten 0.3.0-alpha.3-Implementierung. Lokale Funktionstests mit MediaWiki 1.47.0 sowie Nutzung in der Produktionsumgebung AufEinWort. Der direkte Wechsel von der tatsächlichen öffentlichen 0.2.0-beta auf 0.3.0 und eine Erstinstallation wurden auf isoliertem MariaDB 13.1.2 geprüft. Fünf synthetische Zuordnungen einschließlich beider Sortierschlüssel blieben exakt erhalten; Wiederholung der Wartung und nachfolgende Bearbeitungen gelangen. Beide Wartungsberichte und die lesenden UAI-Werkzeuge wurden geprüft. PostgreSQL und ein vollständiger interaktiver VisualEditor-Test sind nicht abgedeckt. Die Unterstützung komplexer dynamischer Linksyntax, formatierter Sortierschlüssel und nicht kurzer Artikel-URLs ist noch nicht umfassend geprüft.

[Upgrade](UPDATE-0.3.0.de.md) · [Installation / Konfiguration](README.md) · [API](Class-Read-API.md) · [Entwicklungsgeschichte](DEVELOPMENT-HISTORY.md)

Softwaredesign: Klaus Feldmann / AufEinWort. Programmierung: ChatGPT / Sophos.

License / Lizenz: [GPL-2.0-or-later](COPYING).
