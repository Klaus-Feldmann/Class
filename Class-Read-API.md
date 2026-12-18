# Class read APIs (0.2.0-alpha.10)

All requests use the caller's MediaWiki authority, return private non-cacheable responses, and read the stored assignment index. No parsing or write operation is triggered. A missing target has pageId 0. They work with any configured Class namespace name.

## Direct assignments

`action=classassignments&pageid=123&limit=100&offset=0&format=json&formatversion=2`

Returns `version:1`, `pageId`, `title`, `source:assignment-index`, an alphabetically collated list `assignments` of `{title,pageId}` and `nextOffset` (null at the end). This is not a classification made through SWS `#sws-set`. Target read visibility is checked. Pagination is over the current readable sorted list; concurrent changes can shift offsets. The list is indexed, not guaranteed to reflect a revision whose LinksUpdate is still pending.

## Ancestors

`action=classhierarchy&pageid=123&type=class&structured=1&format=json&formatversion=2`

Use `type=category` for native categories. Existing HTML fields remain unchanged. `structured=1` additionally returns `version:1`, `root`, `nodes` (each with `key`, `pageId`, `title`, `parents` containing node keys, and `supplements`), `graphComplete` and `supplementFailed`. The graph preserves cycles and shared nodes; clients must avoid infinite traversal. `complete` refers to rendered paths (row/depth limits); `graphComplete` refers to read graph. A supplement contains text and an optional URL. Empty supplement lists do not imply absence when `supplementFailed` is true. Hidden-category visibility follows the authenticated user settings. Graph and render limits remain unchanged from previous versions.

## Members

`action=classmembers&pageid=123&group=all&structured=1&format=json&formatversion=2`

Opt-in structured result adds `version:1`, `pageId`, `title`, root `supplements`, `groups` with `group`, `members` (`title`, `pageId`, `letter`, `supplements`), `previous` and `next`. Groups: `subassignments`, `pages`, `files`. Continue one group by sending its cursor; zero means no next/previous page. This is a one-branch read, not recursive. The additive memberCounts field is {subassignments,pages,files} (null if a bounded authorized count is unavailable) on the root and subclass members. Use type=category for native category links and counts with the same grouping and supplements; category mode returns structured data; HTML is empty and native CategoryTree rendering is unchanged. Existing class requests without type retain their semantics.

The local MediaWiki 1.47 integration test used SWS 0.10.0-beta.1 with the production-style `/wiki/$1` ArticlePath and Parsoid. The pre-existing Parsoid Class-link recognition assumes short article URLs; installations using `index.php?title=...` require further compatibility work. That parser behavior was not changed in this API update.
