# Class 0.3.0-alpha.3

Adds Special:Wantedclasses (Gewünschte Einordnungen) and Special:Unusedclasses (Verwaiste Einordnungen). Wanted classes have no existing target page and at least one existing source page. Unused classes are existing non-redirect class pages with no members from existing pages. Outgoing parent assignments do not determine whether a class is unused.

Both use the existing class_assignments index, are registered as native query pages, and deliberately exclude membership rows whose source page does not exist. The underlying index is not modified by these reports.

Stop persistent PHP and job processes, replace extensions/Class, and restart. For changed special-page aliases and messages, run `php maintenance/run.php rebuildLocalisationCache --force` if localisation caching is enabled. No database update or general refreshLinks is required from 0.3.0-alpha.2.

The reports use live queries by default and respect the MediaWiki query-page cache configuration. If queries are configured for offline updates, run `php maintenance/run.php updateSpecialPages --only=Wantedclasses` and `php maintenance/run.php updateSpecialPages --only=Unusedclasses`.
