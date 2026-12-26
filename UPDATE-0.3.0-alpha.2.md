# Class 0.3.0-alpha.2

- Optional SWS integration: schema-generated assignments are collected in either load order with SWS 1.0.1. Both extensions remain independently installable.
- GPL-2.0-or-later is registered in Special:Version; the full license is included in COPYING.
- No table, namespace, stored identifier or data migration changes relative to 0.3.0-alpha.1.

## Update

Stop persistent PHP and job processes, replace the Class extension directory with this release, and restart the processes. Preserve the existing Class configuration. For order independence, update SWS to 1.0.1 as well. If SWS 1.0.0 is still installed, keep SWS before Class in LocalSettings.php.

No database updater or general rebuild is required when coming from 0.3.0-alpha.1. Existing cached parser outputs are not retroactively altered.

## Verification

On a page with schema-generated assignments, check that they appear in the classlinks block instead of inline. With CategoryAboveAll enabled, check the position below categories. With it disabled, verify the ordinary block position. Local integration tests on MediaWiki 1.47 with SQLite covered both load orders and independent operation. Production browser validation remains pending.
