# Changelog

All notable changes to ACF Revisions are documented in this file.

## [1.0.2] — 2026-12-26

### Added
- Flexible content fields are detected from the ACF registration, or from post meta when none is registered. Before, only `sections` was copied.
- Meta keys are checked against the registered sub fields.
- Integration tests for saving and restoring.
- User guide, architecture, hooks, development notes and a review with known problems.

### Changed
- PHP 8.3 or later is required. Before, 7.4.
- The guard looks at all detected flexible content fields.

### Fixed
- Saving in the classic editor no longer deletes the sections of the live post. `delete_post_meta()` was called with a revision ID, which WordPress replaces with the parent post.
- Edits on pages with few values are no longer undone. Recovery now restores only rows that lost all their keys during the save.
- `wp acf-revisions restore` refuses a revision without section data. Before, it removed the present sections.
- `wp acf-revisions restore` also restores the layout list, and its backup includes it.
- Backslashes are kept in copies, recovery and restore.
- Long values are also cut between characters in the output of WP-CLI commands.
- README: names of filters and commands that did not exist.

## [1.0.1] — 2026-08-25

Installed on some sites, never published as a release. It still has the data loss of 1.0.0.

### Fixed
- PHP error when viewing a post revision. Long values were cut with `substr()`, which could split a character, for example a Vietnamese letter, and the text comparison of WordPress stopped on it. They are now cut with `mb_substr()`.

## [1.0.0] — 2026-06-27

### Added
- **Bridge Hook 1:** `_wp_put_post_revision` — Copy all `sections_%` and `_sections_%` meta from parent post to revision when a revision is created.
- **Bridge Hook 2:** `wp_restore_post_revision` — Restore all ACF flexible content meta from revision to parent when a revision is restored. Automatically clears ACF field cache.
- **Bridge Hook 3:** `acf/import_field_group` — Snapshot the current field group state before import/modification, with up to 10 historical snapshots stored in options.
- **Bridge Hook 4:** `updated_post_meta` — Track direct meta updates to ACF section fields (for WP-CLI and bulk edit scenarios).
- **Bridge Hook 5:** `acf/save_post` — Pre-save snapshot for diff/rollback comparison.
- **Integrity Check:** Detect orphaned meta keys, missing `_sections` reference keys, and data inconsistencies. Available via WP-CLI and admin UI.
- **WP-CLI Commands:**
  - `wp acf-revisions check` — Full integrity check with optional `--fix` and `--verbose`
  - `wp acf-revisions snapshots` — List field group import snapshots
  - `wp acf-revisions test_bridge` — Test bridge hooks on a specific post
  - `wp acf-revisions revisions` — List revisions, or compare one with the post
  - `wp acf-revisions restore` — Restore sections from a revision
  - `wp acf-revisions options` — List and restore options page copies
- **Guard and recovery:** Stop or repair a save that loses most sections.
- **Options pages:** Keep the last 20 states.
- **Revisions screen:** ACF Sections row, and a notice when the data differs from the latest revision.
- **Admin Tools Page:** Tools → ACF Revisions with one-click integrity check and auto-fix.
- **Uninstall Cleanup:** Removes field group snapshots, transients and per-post meta.
- **Activation Guard:** Verifies ACF Pro 6.0+ is active; deactivates with clear error if not.
