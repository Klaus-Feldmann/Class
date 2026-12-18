# Extension:Class – 0.2.0-alpha.10

## Update from 0.2.0-alpha.9

Replace the existing `extensions/Class` directory with the supplied Class directory. No database update, LocalSettings change or refreshLinks is required. Rebuild the MediaWiki localization cache for the new messages and restart persistent PHP processes. The class member lists use the short heading Entries/Einträge. Node triangles and the direct member counts are independent of native CategoryTree; the configured ClassAssignmentsLabel determines the initial (e.g. Einordnungen → E), otherwise the localized C/K is used. Zero groups are omitted, and an empty node is labeled accordingly. The read-only Class API adds optional native category membership reads; it never modifies category links or CategoryTree counters. SWS and UAI remain optional.


## UAI integration – update from 0.2.0-alpha.8

Replace `extensions/Class` with the supplied Class directory. No database update, LocalSettings change or refreshLinks is required. Existing skin requests are unchanged. The new read-only API is independent of UAI and SWS. See [Class read API](Class-Read-API.md).

## Development pass 6

Optional inline node supplements, retrieved only when a hierarchy or branch is opened. No new database tables, no changes to native category lists or sorting. No SWS dependency. See [hook contract](NodeSupplement-API.md).


## Development pass 5 – update from Class 0.2.0-alpha.6

Replace extensions/Class with the supplied directory. No database update, LocalSettings.php change or refreshLinks is required for this feature (existing assignments must already have been indexed). No change to member section labels, stored assignments, native categories or the two ancestor hierarchies.

On class pages, each of the existing three lists is grouped by the first letter of the MediaWiki category collation applied to the stored sort-key prefix and the title, not by the visible label alone. Single-entry lists remain compact; lists above six entries use MediaWiki's responsive category column styles. Root pagination remains fifty readable entries per group and uses the existing cursors. The normal links and pagination remain usable without JavaScript.

Use the triangle beside a subclass to expand its direct subclasses, ordinary pages and files. Nested branches have no repeated headings; direct member counts use the first character of ClassAssignmentsLabel (localized default C/K), and localized page/file abbreviations. Counts are read in a bounded batch from the membership index, without adding the parent itself or revealing unauthorized members; if the batch cannot be completed, counts are omitted. An empty node has no expansion control. Independent group pagination, lazy loading, path-cycle detection, historic-page restrictions and the depth limit of 40 remain. The read API classmembers also offers type=category for native category branches, including optional supplements and counts; this does not change native category rendering.

Local MediaWiki 1.47.0 tests use SQLite and Vector 2022. Test fixtures cover 52 subclasses, 54 pages, two files, numeric and alphabetic explicit sort keys, cycling paths, permissions and pagination. User-specific gadgets/CSS and MariaDB production volumes require acceptance on AufEinWort.


## Update from Class 0.2.0-alpha.5

The existing ordinary member-page section now uses a title-aware heading (class-member-pages), with the class page name ($1) and configured class namespace name ($2). Membership still depends on the stored assignment index. No database or LocalSettings.php change required.

## Update from Class 0.2.0-alpha.4

Visual refinement of development pass 4: place the category hierarchy toggle after the native horizontal categories; show vertical guide lines on nested lists in both hierarchy trees. Existing LocalSettings.php entries and database schema are unchanged. No refreshLinks required. Category and class lookup, limits and counts are unchanged.

Independent page classes for MediaWiki 1.47.0. Formerly Extension:Etymology (0.1.0-alpha.7). Development pass 4 (historical): native MediaWiki category levels using the same read-only hierarchy engine as class levels.

## Update from Class 0.2.0-alpha.3

Replace extensions/Class with the supplied Class directory. Existing LocalSettings.php entries do not need to be changed. No database schema change or refreshLinks is required. Native category data and markup are retained; no dependency on CategoryTree or Scribunto.

In the native category block, a toggle appears next to the ordinary category links if the current page view has visible categories. Click ⎇ to replace the horizontal presentation with the graph of ancestor categories; ⌥ restores the original native list and editing links. The assignment block continues to operate independently. The same toggle symbols and CSS classes as pass 3 are used. Visible labels and counts use class-category-hierarchy-* system messages. The configuration $wgClassShowCategoryHierarchy = false disables only the category toggle and its read API; $wgClassShowHierarchy controls class levels independently.

The extension reads categorylinks/linktarget in MediaWiki's CategoryLinksTable virtual domain; a bounded join resolves category pages and the hiddencat property. Hidden categories are included if the root is itself a category or the user's native showhiddencats preference is enabled; otherwise excluded, including along ancestor paths. This follows the core visibility policy, not arbitrary client CSS that may reveal hidden categories. For a page with no visible category links, no toggle is inserted. No category or hierarchy API request occurs on page loading, only when opened. The two graph states are separately cached within the current page view; a native category block replacement clears the corresponding graph (including core's detached wikipage.categories hook). VE editor activation suppresses the category toggle in the editing preview; after deactivation the saved view gets its toggle again. Old revisions and diffs do not offer a current-index category graph.

The existing API action=classhierarchy&pageid=... continues to default to type=class; type=category selects the independent native category provider. Both use the same permission checks, cycle handling, bounds, link rendering and partial-result status from pass 3. Native category grouping and membership are untouched. The legacy Modul:Kategoriestufen remains for comparison until pass 7.

### Pass 4 verification (local MediaWiki 1.47.0, SQLite, Vector 2022 and VisualEditor)

- Native categories and class assignments with identical names are returned from separate providers and never mixed; graph with repeated paths, cycles, red links, hidden categories, distinct counts. Category-page hidden categories included, hidden-only article with hidden categories suppressed has no toggle.
- Real WebKit browser: both blocks initially horizontal with zero hierarchy requests, open independent graphs with one API call each, close and reopen without a new request, restore the original native category list HTML exactly, native detached category block replacement resets only its graph. Historic page view has no category toggle.
- Independent disable switches verified with Action API. Previous class graph limits/authorization suite, class browser toggle/error/retry/replacement tests and actual VE save API for adding/removing the first assignment all passed again.
- PHP/JS syntax and ResourceLoader registration checked. Actual MariaDB data sizes, AufEinWort category-editing gadgets/custom CSS and comparison against Modul:Kategoriestufen on Platon remain installation acceptance tests.

Suggested acceptance: on Platon, first verify the native categories are still horizontal, then open and close the category graph. Compare the reachable categories with the existing module, noting the existing tree may have different hidden-category and count conventions. Use a page with both categories and classes; each toggle must operate independently. No production wiki change has been made by the test.


## Update from Class 0.2.0-alpha.2

Replace extensions/Class with the supplied Class directory. Existing LocalSettings.php entries do not need to be changed. No database schema change or refreshLinks is required for this feature.

On an ordinary article the block continues to use the configured Classes/Einordnungen label; on a class page it uses Parent classes/Obereinordnungen. One block replaces the previous duplicate vertical parent list. Subclasses, pages and files remain as before. In the closed state the direct assignments remain ordinary horizontal links, including without JavaScript. Click ⎇ to replace them with a vertically indented graph of the stored parent assignments. Click ⌥ to restore the horizontal view. The hierarchy is collected only on the first opening and is reused for reopening within the same page view. A new page view queries fresh stored data when opened. A VisualEditor save invalidates the previous block and hierarchy. Historical revisions and diff views do not offer the current hierarchy.

Symbols use the mw-collapsible-toggle state classes and aew-collapsible-toggle, without activating MediaWiki's ordinary collapsible-body handler. They can be customized separately from the native MediaWiki toggles via MediaWiki:Class-hierarchy-expand-symbol (default ⎇) and MediaWiki:Class-hierarchy-collapse-symbol (default ⌥). Accessible labels, status messages, counts, errors and cycle labels use class-hierarchy-* system messages. The toggle can be disabled site-wide by setting $wgClassShowHierarchy = false; the horizontal direct assignments remain. $wgClassShowAssignments = false disables that block and its hierarchy completely.

The read-only private Action API action=classhierarchy&pageid=... reads the assignment index, not wikitext. A generic HierarchyParentProvider permits a separate category provider in the next pass. ClassHierarchyParents retrieves graph edges in bounded batches (up to 100 source page IDs per query). Hierarchy deduplicates reads and authorizes visible nodes; path rendering preserves repeated paths but terminates cycles. Missing readable targets are red links. Limits: 40 levels, 500 distinct parent nodes, 5000 read edges and 5000 rendered path nodes, with a cooperative 5-second budget; a running database query cannot be forcibly interrupted by that budget. If a limit is reached, explicit partial-result status replaces the normal count. No shared hierarchy cache. If direct assignments are present but the index is empty, the loaded block says so. Node labels are separately marked for future optional inline SWS enrichment. No SWS code or requests in this release.

### Pass 3 verification (local MediaWiki 1.47.0, SQLite, Vector 2022 and VisualEditor)

- Real WebKit browser: initial horizontal block with no hierarchy API request; opening generates one request and replaces direct links with a vertical list; closing and reopening reuse that response; no duplicate parent section, subclass list retained; network failure and retry; block replacement invalidates the response. No JS errors in that test.
- Action API and graph tests: direct assignments, repeated shared ancestor, cycle on both paths, red link for missing target, distinct count excluding root, source IDs queried at most once, depth/node/edge/rendered-row limits, simulated per-title authorization denies a branch and excludes it from both count and traversal. Private cache mode.
- Disabled hierarchy: direct block remains, hierarchy API denies request. Historic API parse: old revision does not offer a toggle, current revision does. VisualEditor save API: adding a first assignment returns the hierarchy-enabled block; removal returns an empty block.
- PHP and JavaScript syntax checked. Actual MariaDB data volumes, custom AufEinWort CSS and interactive VisualEditor editing on AufEinWort still require installation acceptance.

Suggested acceptance: visit Einordnung:Johann Wolfgang von Goethe (four direct parent links); toggle, close and reopen; inspect an article including categories and classes; edit and save one assignment via VisualEditor; verify its parent list after opening. Category hierarchy and SWS field values are intentionally reserved for later passes.


## Update from Class 0.2.0-alpha.1

Replace extensions/Class with the Class directory supplied in this release. Existing LocalSettings.php entries do not need to be changed. No database schema change or refreshLinks is required for this update. The Special:Version credits now list Klaus Feldmann / AufEinWort (Softwaredesign) and ChatGPT/Sophos (Programmierung).

The namespace and talk namespace names remain configured in LocalSettings.php. If an administrator intentionally changes the namespace name, use the standard $wgNamespaceAliases setting to preserve the previous prefix, e.g.:

```php
$wgClassNamespaceName = 'Sachgruppe';
$wgClassNamespaceTalkName = 'Sachgruppe_Diskussion';
$wgNamespaceAliases['Einordnung'] = 7490;
$wgNamespaceAliases['Einordnung_Diskussion'] = 7491;
```

These are example changes, not additional settings needed for AufEinWort. The namespace ID is unchanged. For interface labels, omit the corresponding explicit LocalSettings label or set it to an empty string to let MediaWiki:Class-page-assignments, MediaWiki:Class-parent-assignments and MediaWiki:Class-child-assignments supply them. Nonempty LocalSettings labels take priority.

Pass 2 verification on the local MediaWiki 1.47.0 test copy: actual message-page edits produce the three configured labels and the matching VisualEditor configuration. Explicit LocalSettings labels override them. Sachgruppe, Einordnung and Page_class all resolve to namespace 7490 and the same existing page ID; the talk aliases resolve to 7491, Category remains 14. Both parsers and stored assignments agree after switching the name. The conflicting namespace name Kategorie is rejected; the Cornish alias Class still resolves to 14. Special:Version credit metadata was read from the extension registry. No MariaDB or browser retest in this pass.


## Upgrade in AufEinWort

1. Back up the database and LocalSettings.php. Preserve the old Etymology extension directory for rollback.
2. Copy the directory Class into extensions/Class.
3. Replace wfLoadExtension( 'Etymology' ) and its old Etymology configuration entries with the following block; do not load both extensions.

```php
wfLoadExtension( 'Class' );
$wgClassNamespace = 7490;
$wgClassNamespaceName = 'Einordnung';
$wgClassNamespaceTalkName = 'Einordnung_Diskussion';
$wgClassAssignmentsLabel = 'Einordnungen';
$wgClassParentAssignmentsLabel = 'Obereinordnungen';
$wgClassChildAssignmentsLabel = 'Untereinordnungen';
$wgClassShowAssignments = true;
// Optional English prefix, only if not already in use in this wiki:
$wgNamespaceAliases['Class'] = 7490;
$wgNamespaceAliases['Class_talk'] = 7491;
```

Preserve any other custom settings and aliases, especially if a previous installation used a different namespace ID or name. The names above are for AufEinWort. Check existing namespace and interwiki names before adding optional aliases. Never renumber an existing namespace.

4. In the MediaWiki installation directory, run:

```sh
php maintenance/run.php update --quick
php maintenance/run.php Class:InspectAssignments --stored EtymologyProbe
```

Use the second command with an existing probe page, if the original probe no longer exists. Check direct assignments, member lists, and editor functionality. Open the wiki again in the browser so that new ResourceLoader modules are loaded. If existing stored assignments are intact, a wholesale refreshLinks/rebuild of pages is unnecessary for the rename. If both parsers report assignments but the stored result is empty, test refreshLinks on the source page ID first (refreshLinks --e PAGE_ID PAGE_ID). After a successful test, refreshLinks --namespace 7490 repairs missing assignments in that namespace. This resolved the observed missing subassignments in AufEinWort after the first upgrade; the origin of the missing rows remains undetermined.

## Data compatibility

The physical SQL table etymology_assignments and all eta_* columns/indices are intentionally unchanged. The ParserOutput extension-data key etymology:assignments, Parsoid property mw:PageProp/EtymologyAssignment and data-etymology-* attributes remain stable for cached content, queued Jobs and editor round-trips. The historical DOM IDs and pagination parameters remain stable for existing styles and links. There is no copy, drop, rename, or rebuild of assignment data during the upgrade.

The public extension identifier, PHP namespace MediaWiki\Extension\Class, ResourceLoader module ext.class.visualEditor, new configuration keys, messages, JS configuration and maintenance script entry point now use Class. Do not retain old Etymology-prefixed settings; migrate them explicitly in LocalSettings.php. Old custom system message texts can be transferred to the corresponding class-* system messages. The namespace ID and titles remain unchanged with the upgrade configuration above.

Rollback: restore the former LocalSettings.php extension block and load Etymology again instead of Class. Both versions use the same assignment table and parser format.

## Fresh installation

Copy Class into extensions/Class; add wfLoadExtension( 'Class' ); run php maintenance/run.php update --quick. Namespace IDs 7490 and 7491 must be free; use $wgClassNamespace for a different free even ID only before initial use.

The English default visible namespace is Class and Class talk; German Klasse and Klasse Diskussion. MediaWiki 1.47's Cornish localization already aliases Class to Category (NS 14); consequently the canonical technical namespace names are Page_class and Page_class_talk, and if the default Class would conflict with an existing content-language alias we fall back to Page_class (Page class). Never override the existing Cornish category alias. Namespace names are based on wiki content language rather than user interface language. A custom actual namespace name and talk namespace name can be configured through $wgClassNamespaceName and $wgClassNamespaceTalkName. Use $wgNamespaceAliases to preserve older prefixes. Name/ID conflicts are rejected; verify additional aliases for the individual installation.

Visible labels separately configurable: MediaWiki:Class-page-assignments, MediaWiki:Class-parent-assignments, MediaWiki:Class-child-assignments, and other class-* messages. An explicit LocalSettings label wins over the relevant system message. LocalSettings keys are listed in extension.json. The namespace name itself is configured in LocalSettings, not by a normal system message.

## Existing functionality

- Class links such as [[Class:Name]] (AufEinWort [[Einordnung:Name]]) add independent assignments analogous to categories. A leading colon makes the link visible instead. Sort keys use the pipe syntax and DEFAULTSORT.
- Classified pages show a separate link block, including assignments from templates. Class pages list parent classes, subclasses, pages and files; pagination is independent.
- VisualEditor provides a classes entry in its page options; direct assignments may be edited and template assignments are listed read-only. Same assignment editing functions as Etymology 0.1.0-alpha.7.
- Both PHP parser and Parsoid support simple assignments; complex dynamic link syntax and formatted sort keys are not newly implemented or exhaustively tested.
- No SWS, UAI, Scribunto or CategoryTree dependency.

## Local verification of pass 1

MediaWiki 1.47.0 test copy with SQLite and existing Etymology data: update --quick completed, all 127 existing assignment rows including sort keys and all 146 page namespace/title/ID records identical before and after the database update. PHP parser / Parsoid and stored rows for EtymologyProbe agree, including separate gleichnamig category and template assignment. VisualEditor save API returns the new block on adding assignment and clears it on removal; this tests the API path, not an interactive browser session. PHP syntax and JavaScript syntax checked. Actual title resolution tested for German, English, Cornish and custom names. In Cornish Class:X still resolves to NS 14, Page_class:X to NS 7490. No direct source references to Etymology found in the locally inspected SWS/UAI source paths. Real AufEinWort MariaDB/VisualEditor and UAI integration tests remain for installation acceptance.
