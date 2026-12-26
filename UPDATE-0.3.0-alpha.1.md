# Class 0.3.0-alpha.1 – Bereinigung und Datenbankmigration

## Installation von 0.2.0-alpha.10

1. Datenbank, extension/Class-Verzeichnis und LocalSettings.php sichern.
2. Alle geöffneten VisualEditor-Editoren schließen. Schreibzugriffe sperren,
   laufende Jobs abschließen lassen und Hintergrund-Jobrunner vor dem Update
   stoppen. Während der Migration darf kein alter PHP-Prozess mehr schreiben.
3. Das Class-Verzeichnis vollständig ersetzen, nicht darüberkopieren.
   Bestehende Class-Konfiguration und Namensraum-IDs bleiben unverändert.
4. Im MediaWiki-Verzeichnis ausführen:

   `php maintenance/run.php update --quick`

   Der Updater legt class_assignments mit cla_* Spalten und Index an.
   Er kopiert die vorhandene legacy-Tabelle nur in die leere Zieltabelle
   und prüft Anzahl, Primärschlüssel und beide Sortwerte. Erst bei
   Übereinstimmung entfernt er die alte Tabelle. Bei einer Abweichung
   bricht der Updater ab und lässt beide Tabellen bestehen.
   Bei Unterbrechung kann der Updater nach Prüfung wieder ausgeführt werden;
   bereits identische Zielzeilen werden nicht erneut eingegeben.
5. Da die alte Parser-/Parsoid-Serialisierung absichtlich nicht weiter
   ausgewertet wird, den festen UTC-Wert für `$wgCacheEpoch` einmalig auf
   den Installationszeitpunkt erhöhen (Terminal `date -u +%Y%m%d%H%M%S`).
   Den ausgegebenen Wert als feste Zeichenfolge in LocalSettings.php setzen,
   keinesfalls dynamisch bei jeder Anfrage erzeugen.
   Nicht aktualisierte ParserOutputs dürfen den migrierten Index nicht
   leeren. Neue ParserOutputs enthalten einen ausdrücklichen Class-Datensatz
   auch bei null Zuordnungen. Laufende VE-Sitzungen mit altem HTML sind
   nicht kompatibel: nach dem Update neue Sitzungen öffnen.
6. PHP-Prozesse neu starten, Wiki und Hintergrundjobs wieder freigeben.
   Mit einem bestehenden Beispiel prüfen:

   `php maintenance/run.php Class:InspectAssignments --stored "Johann Wolfgang von Goethe"`

   PHP-Parser, Parsoid und gespeicherte Zuordnungen müssen übereinstimmen.
   Die Migration erfordert keinen globalen Neuaufbau des Zuordnungsindex.

## Änderungen

- Tabelle class_assignments, Spalten/Index cla_*; der alte Name verbleibt
  ausschließlich im Migrationscode. Keine parallelen Laufzeitpfade.
- #classlinks.classlinks, #class-members, .class-member-group,
  class-* URL-Parameter statt alter Etymology-Parameter.
- class:assignments, class:assignment-block, mw:PageProp/ClassAssignment
  und data-class-* in Parsoid/VisualEditor.
- Unabhängige CSS für Class-Links und Mitgliederlisten. MediaWiki-eigene
  Kategorie-IDs und CSS-Klassen nur noch beim tatsächlichen Zugriff
  auf native Kategorien; gemeinsame MediaWiki-Sortierfunktionen bleiben
  als bewusst genutzte Systemdienste erhalten.
- Native Kategorie-Mitglieder haben im read-API nur numerische Counts,
  niemals die Class-Zählbeschriftungen. Auf Class-Seiten bleibt die
  konfigurierbare Initiale (Einordnungen: E) bestehen.
- URL in Spezial:Version: https://www.mediawiki.org/wiki/Extension:Class.

Keine Änderungen an SWS, UAI oder deren API-Katalogen. Externe eigene CSS
oder Gadgets, die auf die alten IDs verweisen, sind entsprechend
anzupassen. Der neue Selektor für CategoryAboveAll ist #classlinks.

## Rückkehr zur vorherigen Version

Wegen der bewusst inkompatiblen Datenbankschema- und Parseränderung
nicht nur die alten PHP-Dateien zurückkopieren. Für eine Rückkehr vor
Wiederaufnahme von Schreibzugriffen das Datenbank- und Extension-Backup
zusammen wiederherstellen. Nach weiteren produktiven Änderungen wäre
eine separate Rückmigration nötig, um diese Änderungen zu erhalten.

## Tests

Lokales MediaWiki 1.47 mit SQLite: 136 Zuordnungen vor/nach der Migration
bytegenau verglichen. Wiederholtes update erfolgreich. Beide Parser, gespeicherte
Anlage und Entfernung, gleiche Kategorienamen, direkte Mitglieder und Counts
für beide Typen, VE-API-HTML und Extension-URL geprüft. PHP/JS Syntax geprüft.
MariaDB und PostgreSQL wurden nicht lokal ausgeführt; die Migration verwendet
MediaWikis datenbankunabhängige Schema- und InsertSelect-APIs. Vollständigen
interaktiven VisualEditor-Browsertest nach Installation noch durchführen.
