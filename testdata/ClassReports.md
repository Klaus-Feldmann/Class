# Maintenance-report regression cases

In a disposable MediaWiki 1.47 installation with Class enabled, create:
- Existing class A, used by a regular page and class B.
- Existing class B, assigned to A but with no incoming assignments.
- Existing class C, a redirect to A.
- A missing class X, assigned to a regular page and a class page.
- A missing class Y, assigned to one regular page.

Expected: Wantedclasses lists X with 2 members before Y with 1. Unusedclasses lists B, not A or C. The regular page's native categories must not affect these results.

In an isolated test database only, simulate an orphaned assignment by adding a class_assignments row with a nonexistent cla_from page ID. Test an existing class with no members, a missing class with no members, and X. Expected: the existing empty class remains unused, the missing class remains absent from Wantedclasses, and X still has 2 entries.

Check localized German aliases, HTML pagination, list=querypage API, and updateSpecialPages for both canonical names when MediaWiki is configured for offline query-page updates.
