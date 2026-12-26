# Class 0.3.0 – reguläre Veröffentlichung und Upgrade
[English](UPDATE-0.3.0.md)

Die reguläre Version übernimmt die erprobte Implementierung von 0.3.0-alpha.3. Class bleibt unabhängig von SWS, UAI und CategoryTree.

| Ausgangsversion | Vorgehen |
| --- | --- |
| Noch nicht installiert | [Erstinstallation](README.de.md#einrichtung) |
| Öffentliche 0.2.0-beta / 0.2.0-alpha.10 | Vollständige Migration unten |
| 0.3.0-alpha.1 bis alpha.2 | Ordner vollständig ersetzen, Lokalisierungscache erneuern, dauerhafte Prozesse neu starten; keine weitere Migration oder Neuindizierung |
| 0.3.0-alpha.3 | Ordner vollständig ersetzen, dauerhafte Prozesse neu starten; kein Datenbankupdate, Namensraumwechsel oder Neuaufbau |

Bei älteren Versionen zuerst tatsächlichen Namensraum und Datenbankschema prüfen. Vorhandene Namensraum-IDs niemals ändern.

## Von der öffentlichen 0.2.0-beta

1. Datenbank, LocalSettings.php und alten Extension-Ordner sichern. Wiederherstellung prüfen. Bestehende Namensraum-IDs und Benennungen einschließlich Diskussionsnamensraum erhalten. Offene VisualEditor-Sitzungen schließen; Bearbeitungen sperren, laufende Jobs abschließen und automatische Jobrunner sowie dauerhafte PHP-Prozesse vor Codewechsel anhalten.
2. Class-0.3.0.zip außerhalb des Webverzeichnisses entpacken. Den alten Ordner aus dem Webverzeichnis verschieben und durch den vollständigen neuen Class-Ordner ersetzen, nicht darüberkopieren. Loader und Konfiguration beibehalten.
3. Im MediaWiki-Hauptordner ausführen:

   ```sh
   php maintenance/run.php update --quick
   php maintenance/run.php rebuildLocalisationCache --force
   ```

   Der Updater legt class_assignments an, kopiert etymology_assignments einschließlich Quell-ID, Ziel und beider Sortierschlüssel und entfernt die alte Tabelle erst nach Prüfung sämtlicher Datensätze und Anzahlen. Eine bereits identische Zieltabelle wird bei Wiederholung akzeptiert. Bei Abweichungen bricht er ab und erhält beide Tabellen. Bei Fehlern anhalten und klären, keine Tabellen löschen.
4. Alte Parserausgaben ungültig machen: unmittelbar vor Wiederinbetriebnahme einmal `date -u +%Y%m%d%H%M%S` ausführen. Die ausgegebene UTC-Zeit als **festen** String in LocalSettings.php für `$wgCacheEpoch` setzen, gegebenenfalls den bisherigen Wert erhöhen. Nicht dynamisch bei jedem Aufruf berechnen. Alte Parser-Metadaten und offene VE-Sitzungen sind mit der neuen Class-Serialisierung nicht kompatibel. Eigene CSS-Regeln/Gadgets bei Bedarf an `#classlinks` und class-* Bezeichner anpassen.
5. PHP- und Jobprozesse wieder starten. Beispielseiten mit `php maintenance/run.php Class:InspectAssignments --stored "SEITENTITEL"` prüfen. Einordnungen, native Kategorien, Hierarchien, Zähler und beide Wartungsberichte kontrollieren. Neue VE-Sitzungen öffnen. Kein globaler refreshLinks oder Neuaufbau des Zuordnungsindex erforderlich.

Eine Rücknahme nach der Migration erfordert zusammengehörige Sicherungen von Datenbank, Konfiguration und Programmcode; nicht lediglich die alte Extension zurückkopieren. Nach weiteren produktiven Bearbeitungen ist ein gesondertes Wiederherstellungskonzept nötig.

## Prüfstand

Direkte Migration von der öffentlichen 0.2.0-beta auf MediaWiki 1.47 mit MariaDB 13.1.2: fünf synthetische Zuordnungen einschließlich beider Sortierschlüssel exakt erhalten, native gleichnamige Kategorie und Vorlageneinordnungen, Wiederholung des Updaters und spätere Änderungen geprüft. Separate Erstinstallation und beide Wartungsberichte über API bestanden. Frühere SQLite-Migration mit 136 Zeilen geprüft. Die produktive alpha.3 und die lesenden UAI-0.6.0-Werkzeuge sind auf AufEinWort erprobt. PostgreSQL und vollständiger interaktiver VisualEditor-Test sind nicht abgedeckt.
