# Extension:Class 0.2.0-beta

Class adds a second, independent classification system to MediaWiki, alongside native categories. It gives authors a familiar way to classify pages, templates and files without mixing their classifications with existing category assignments.

For example, categories may organize encyclopedia subjects or maintenance tasks, while classes organize research material, terminology or another classification scheme. The same page can belong to both systems.

[Deutsch](README.de.md) · [Read API](Class-Read-API.md) · [Optional node supplements](NodeSupplement-API.md) · [Development history](DEVELOPMENT-HISTORY.md)

## Functionality

| Native MediaWiki categories | Extension:Class |
| --- | --- |
| Category namespace and category links | Separate configurable Class namespace and class links |
| Multiple memberships, sort keys, template assignments | Independent memberships, sort keys, template assignments |
| Parent categories, subcategories, member pages and files | Parent classes, subclasses, member pages and files |
| CategoryTree (separate extension) | Built-in expandable class tree with direct member counts |
| Category ancestor levels | Class also computes and displays the ancestor hierarchy of native categories, without changing category assignments or CategoryTree |

Class supports the PHP parser, Parsoid and optional VisualEditor page options for direct assignments. Template-inherited classes are displayed read-only in VisualEditor. The class tree loads branches on demand, starts collapsed, distinguishes empty nodes, and detects cycles. Counts exclude the parent itself and distinguish subclasses, pages and files; incomplete counts are omitted. Class also provides structured read APIs for both class and native category membership and ancestor hierarchies.

CategoryTree is not required. Native categories, their counters and CategoryTree's own rendering remain unchanged. The native category ancestor view is optional and can be disabled independently.

## Installation

Requirements: MediaWiki 1.47.0 or later; tested with 1.47.0, Vector 2022 and standard short article URLs (e.g. `/wiki/$1`). VisualEditor, SemanticWikiSchema and User AI are optional.

1. Extract the release archive so that the extension is at `extensions/Class`.
2. Add to `LocalSettings.php`:

   ```php
   wfLoadExtension( 'Class' );
   ```

3. Run from the MediaWiki installation directory:

   ```sh
   php maintenance/run.php update --quick
   ```

Class uses namespace IDs 7490 and 7491 by default. Both must be free on first installation. If necessary, choose a different free even ID **before** creating classes. Do not change the namespace ID of an existing installation without a migration. Default namespace names depend on the wiki content language (Class in English, Klasse in German); the technical fallback is Page_class where Class conflicts with an existing alias.

For a new installation using Einordnung as its namespace and label:

```php
$wgClassNamespaceName = 'Einordnung';
$wgClassNamespaceTalkName = 'Einordnung_Diskussion';
$wgClassAssignmentsLabel = 'Einordnungen';
$wgClassParentAssignmentsLabel = 'Obereinordnungen';
$wgClassChildAssignmentsLabel = 'Untereinordnungen';
```

## Usage

```wikitext
[[Category:Geography]]
[[Class:Research material|Sort key]]
```

Use the configured namespace prefix (e.g. `[[Einordnung:Beispiel]]` or `[[Klasse:Beispiel]]`). A leading colon makes the link visible instead of assigning the page. Assign classes to classes to form the hierarchy. Category and class membership may coexist, even with identical names. On an ordinary page, open the respective hierarchy toggle to see ancestor levels. On a class page, expand the triangles beside subclasses to see the direct entries.

The options `$wgClassShowAssignments`, `$wgClassShowHierarchy`, `$wgClassShowCategoryHierarchy` and `$wgClassShowMemberTree` control their respective views independently.

## Optional integrations

- **[SemanticWikiSchema](https://github.com/Klaus-Feldmann/SemanticWikiSchema)**: display a selected field value beside nodes, including in category hierarchies rendered by Class. Class works without SWS.
- **[User AI](https://github.com/Klaus-Feldmann/User-Ai)**: read assignments, class and category hierarchies, and direct members through the Class API. No UAI dependency.

## Upgrade from 0.2.0-alpha.10

Replace the existing extension files with this release; it includes the final node-triangle patch. No new schema migration or refreshLinks is required from alpha.10. Preserve the existing namespace and LocalSettings. Restart persistent PHP processes after replacing the files. Earlier Etymology migrations are documented in the development history.

## Beta status

The features were tested on MediaWiki 1.47.0 (local SQLite test installation and the AufEinWort production installation). The latest class tree was visually accepted on 18 December 2026. Other skins, MediaWiki versions, complex dynamic link syntax and formatted sort keys are not exhaustively tested; installations without short article URLs require additional Parsoid compatibility testing (see read API notes). A page may occur on multiple paths; cycles and processing limits are handled explicitly.

Software design: Klaus Feldmann / AufEinWort. Programming: ChatGPT / Sophos.

License / Lizenz: [GPL-2.0-or-later](COPYING).
