# Class 0.3.0

Regular release for MediaWiki 1.47+, consolidating the tested 0.3.0-alpha.3 implementation.

- Independent namespace and membership index; native categories remain independent.
- Migration from the previous public 0.2.0-beta to class_assignments verifies counts and each row before retiring the legacy table.
- Native Wantedclasses and Unusedclasses maintenance reports.
- Class-specific DOM/CSS and VisualEditor metadata; optional SWS integration recognizes generated assignments in either load order (SWS 1.0.1+); optional UAI read tools.
- Direct public upgrade, repeat updater, first installation and reports tested on isolated MariaDB 13.1.2. Earlier SQLite migration and live AufEinWort acceptance documented separately.

**Read the [upgrade guide](UPDATE-0.3.0.md) ([Deutsch](UPDATE-0.3.0.de.md)) before replacing an existing installation.**

## Previous public release 0.2.0-beta
First public beta; independent class namespace, member tree and read API. Historical details: [development history](DEVELOPMENT-HISTORY.md).

GPL-2.0-or-later.
