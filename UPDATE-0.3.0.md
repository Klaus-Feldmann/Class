# Class 0.3.0 — regular release and upgrade
[Deutsch](UPDATE-0.3.0.de.md)

The regular release consolidates the tested 0.3.0-alpha.3 implementation; Class remains independent of SWS, UAI and CategoryTree.

| Starting version | Path |
| --- | --- |
| Not installed | [First installation](README.md#installation) |
| Public 0.2.0-beta / 0.2.0-alpha.10 | Full migration below |
| 0.3.0-alpha.1–alpha.2 | Replace complete directory, rebuild localization, restart persistent processes; no additional migration or index rebuild |
| 0.3.0-alpha.3 | Replace complete directory and restart persistent processes; no database update, namespace change or index rebuild |

For versions older than 0.2.0-alpha.10, inspect their actual namespace and schema before planning an upgrade; never renumber an existing namespace.

## Previous public 0.2.0-beta

1. Back up the database, LocalSettings.php and old extension directory. Verify recovery. Preserve the existing namespace and talk namespace IDs and names. Close existing VE editing sessions, disable edits and drain existing jobs; pause automatic workers and persistent PHP processes before replacing code.
2. Extract Class-0.3.0.zip outside the web root. Move the old extension out of the web root and replace it with the complete Class directory, not an overlay. Keep the existing loader and configuration.
3. Run from the MediaWiki root:

   ```sh
   php maintenance/run.php update --quick
   php maintenance/run.php rebuildLocalisationCache --force
   ```

   The updater creates class_assignments and copies the original etymology_assignments rows, including source, target and both sort values. Only after verifying every row and count does it retire the old table. It accepts a previously copied identical target on repeat; mismatches stop the updater and preserve both tables. Stop on errors; do not delete tables or blindly rerun.
4. Invalidate outdated parser outputs: run `date -u +%Y%m%d%H%M%S` once immediately before returning to service. Set the resulting UTC timestamp as a **fixed** string in LocalSettings.php (`$wgCacheEpoch`), advancing the existing value if required. Never evaluate the timestamp dynamically on every request. Old metadata and old VisualEditor sessions are incompatible with the new Class serialization. Update custom CSS/gadgets to use `#classlinks` and the class-* identifiers as appropriate.
5. Restart PHP and job processes and inspect representative pages with `php maintenance/run.php Class:InspectAssignments --stored "PAGE TITLE"`. Confirm class memberships, native categories, tree and counts, and both maintenance reports. Reopen VE sessions. No global refreshLinks or index rebuild is required for this migration.

Rollback after migration requires matching database, configuration and extension backups, not only the old code. After resumed edits, a separate recovery plan is needed to preserve newer changes.

## Verified scope

Exact public 0.2.0-beta (tag v0.2.0-beta) → 0.3.0 on isolated MediaWiki 1.47 / MariaDB 13.1.2, including native saves, independent same-named category, transcluded assignments, five source/target rows and both sort values byte-for-byte, repeat updater, and new assignment addition/removal. Separate fresh MariaDB installation and Wantedclasses/Unusedclasses API regressions passed. Prior alpha migration was checked on SQLite with 136 rows. Production alpha.3 and UAI 0.6.0 read-only integration are exercised on AufEinWort. PostgreSQL and a full interactive VisualEditor session are not qualified by these tests.
