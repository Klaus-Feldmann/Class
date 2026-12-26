# Class 0.3.0

Independent page classes and class memberships for MediaWiki 1.47.
Project page: https://www.mediawiki.org/wiki/Extension:Class

[Deutsch](README.de.md) · [Upgrade guide](UPDATE-0.3.0.md) · [Release notes](RELEASE-NOTES.md)

**Existing installations:** do not use the fresh-install steps. The previous public 0.2.0-beta requires a database migration. See the upgrade guide before replacing files.

## Installation

Copy the Class directory into extensions/Class, add
`wfLoadExtension( 'Class' );` and run `php maintenance/run.php update --quick`.
Namespace IDs 7490 and 7491 must be free on a fresh install; configure another
free even ID only before initial use. An existing namespace must never be
renumbered.

Example configuration for AufEinWort (preserve the existing settings when updating):

```php
wfLoadExtension( 'Class' );
$wgClassNamespace = 7490;
$wgClassNamespaceName = 'Einordnung';
$wgClassNamespaceTalkName = 'Einordnung_Diskussion';
$wgClassAssignmentsLabel = 'Einordnungen';
$wgClassParentAssignmentsLabel = 'Obereinordnungen';
$wgClassChildAssignmentsLabel = 'Untereinordnungen';
$wgClassShowAssignments = true;
```

The English default visible namespace is Class and Class talk; German Klasse
and Klasse Diskussion. MediaWiki's Cornish localization already aliases Class
to Category (NS 14); consequently the canonical technical namespace names
are Page_class and Page_class_talk, and if the default Class would conflict
with an existing content-language alias we fall back to Page_class.
Namespace names are based on wiki content language, not interface language.
Names and aliases must not conflict with existing namespaces.
Explicit LocalSettings labels override the corresponding class-* system messages.
All settings are listed in extension.json.

## Optional SemanticWikiSchema integration

Class operates independently of SWS. With SWS 1.0.1 and Class 0.3.0-alpha.2
or newer, either extension can be loaded first. Assignments from
schema-generated wikitext are collected irrespective of load order.
For SWS 1.0.0, load SWS before Class.

## Maintenance reports

- Special:Wantedclasses: missing class pages referenced by existing pages, ordered by member count.
- Special:Unusedclasses: existing non-redirect class pages with no existing members, ordered by title.

The reports use the Class index and exclude membership rows whose source page no longer exists. They are native MediaWiki QueryPages, available under Maintenance reports and through `list=querypage`. By default they read the current stored index; MediaWiki query-page cache configuration and limits remain in effect. If configured for offline updates, use `updateSpecialPages --only=Wantedclasses` or `--only=Unusedclasses`.

## Upgrade from 0.3.0-alpha.2

Replace the extension directory and restart persistent PHP and job processes.
No database migration or index rebuild is needed. See [UPDATE-0.3.0-alpha.3.md](UPDATE-0.3.0-alpha.3.md).

## Upgrade from 0.3.0-alpha.1

Replace the Class extension directory. No database update is required.
See [UPDATE-0.3.0-alpha.2.md](UPDATE-0.3.0-alpha.2.md).

## Upgrade from the public 0.2.0-beta / 0.2.0-alpha.10

This release intentionally changes persisted identifiers, not page titles or IDs.
Read [UPDATE-0.3.0.md](UPDATE-0.3.0.md) before installation.
Stop web writes and background workers during migration. The old index is
copied, checked row for row and retired only after equality is established.
Close old VisualEditor sessions and invalidate earlier parser outputs by advancing
the fixed UTC CacheEpoch as described in the update notes. No bulk refreshLinks
is required for the data migration.

All active Class identifiers now use the Class terminology. The assignment
box is #classlinks.classlinks, membership lists use class-* identifiers,
parser metadata uses class:assignments, and Parsoid/VisualEditor interchange uses
mw:PageProp/ClassAssignment and data-class-* attributes.
The only former database identifiers used in program code are in the
one-time migration. New installations never create the former table.

## Behavior

- `[[Class:Name]]` (AufEinWort: `[[Einordnung:Name]]`) adds an independent assignment.
  A leading colon makes the link visible instead. Pipe syntax and DEFAULTSORT
  provide sort keys. The PHP parser and Parsoid agree for plain targets and sort
  keys; complex dynamic link syntax and formatted sort keys are not supported
  exhaustively.
- Assigned pages show their direct Class links, including template assignments.
  A separate, lazy hierarchy toggle displays ancestor classes. Class pages list
  direct subclasses, ordinary pages and files with independent pagination.
  Class member headings, styles, counts and collapsible nodes are independent of
  native CategoryTree.
- The configured ClassAssignmentsLabel determines the initial of the subclass
  count (default localized C/K). Counts omit zero groups and include authorized
  direct members only. Empty nodes do not offer a branch expansion. Branches
  load on demand, use separate group cursors, and protect against path cycles.
- Class optionally provides a separate hierarchy toggle in the native categories
  block using type=category. Native category data, CSS classes, CategoryTree
  markup and labels are not changed. Its optional structured member API returns
  numerical category counts without Class count HTML. Native MediaWiki collation
  is reused solely as a sorting service for Class.
- VisualEditor provides an assignments page; direct assignments are editable,
  inherited template assignments are read-only. Note that changes in markup
  identifiers require new editor sessions after this upgrade.
- SWS, UAI, Scribunto and CategoryTree are optional. See the [read APIs](Class-Read-API.md)
  and [optional node supplement hook](NodeSupplement-API.md).

## Local verification

MediaWiki 1.47 / SQLite: 136 existing rows copied, exact equality independently
confirmed including source, target and both sort values; old table removed;
repeated updater run leaves the migrated data intact. Both parsers and the
stored index agree on same-named independent native categories and Class
assignments. Creation and removal of Class assignments preserve native categories.
API checks confirmed independent category/class counts, empty category-mode
member HTML, classlinks in the VisualEditor save configuration, cleared
assignment block after removal, and the extension URL. PHP and JavaScript
syntax checked. The direct upgrade from the exact public 0.2.0-beta and a fresh installation were also tested on isolated MediaWiki 1.47 / MariaDB 13.1.2. All five synthetic persisted assignments, including both sort values, were preserved; repeat update and subsequent edits passed. Both maintenance reports, their German aliases and querypage API passed on MariaDB. Live UAI 0.6.0 reads of assignments, hierarchy and members passed on AufEinWort (Class 0.3.0-alpha.3). PostgreSQL and full interactive VisualEditor / browser acceptance remain installation tests.

## Regular release 0.3.0

See [upgrade instructions](UPDATE-0.3.0.md). The regular release retains the tested alpha.3 implementation.
