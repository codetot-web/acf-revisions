=== ACF Revisions ===
Contributors: codetot
Tags: acf, advanced custom fields, revisions, flexible content
Requires at least: 6.4
Tested up to: 7.0
Stable tag: 1.0.2
Requires PHP: 8.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bridge hooks to save ACF Flexible Content field values and reference keys into WordPress post revisions, enabling recovery after accidental data loss.

== Description ==

ACF Flexible Content fields store their data using dynamic post meta keys (e.g. `sections_0_title`, `sections_3_image`, `_sections_0_title`) that WordPress core revisions cannot track by default.

This plugin bridges that gap, ensuring that when you restore a revision, all your ACF Flexible Content data — including layouts, field values, and reference keys — is fully restored alongside the post content.

= Features =

* **Automatic Revision Bridge** — When a revision is created, all ACF Flexible Content meta is automatically copied from the parent post to the revision.
* **Revision Restore** — When a revision is restored, all ACF meta is copied back and ACF's field cache is cleared.
* **Field Group Import Safety** — Before `acf/import_field_group` modifies the flexible content field group, a snapshot is saved for recovery.
* **Integrity Check** — Run from WP-CLI or admin UI to detect orphaned meta keys, missing reference keys, and data inconsistencies.
* **WP-CLI Commands** — `wp acf-revisions check`, `wp acf-revisions snapshots`, `wp acf-revisions test_bridge`

= How It Works =

WordPress 6.4 introduced meta revisioning support (`revisions_enabled` in `register_post_meta()`), but this only works for statically-registered meta keys. ACF Flexible Content uses dynamic keys that change per save (indexed layouts with field-specific keys).

This plugin hooks into three critical points:

1. **`_wp_put_post_revision`** — When a revision is created, all `sections_%` and `_sections_%` meta keys are copied from the parent post to the revision.
2. **`wp_restore_post_revision`** — When a revision is restored, the meta is copied back from the revision to the parent post, and ACF's internal field cache is cleared.
3. **`acf/import_field_group`** — Before the flexible content field group is modified, the current state is snapshotted for recovery.

== Installation ==

1. Upload the `acf-revisions` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. **Requires ACF Pro 6.0+** to be active
4. That's it — the bridge hooks work automatically on every save and revision restore

== Frequently Asked Questions ==

= Does this work with ACF Free? =

No. ACF Free does not include Flexible Content fields. ACF Pro 6.0 or later is required.

= Does this work with options pages? =

Yes. The last 20 states of ACF options pages are kept before each save. List and restore them with `wp acf-revisions options`.

= Will this slow down my site? =

The performance impact is negligible. Each save copies approximately 100-150 meta keys (for a typical page with 10 sections). This adds less than 50ms per save operation.

= Can I configure which post types are monitored? =

Yes. Use the `acfr_post_types` filter:

`add_filter( 'acfr_post_types', function( $post_types ) { return array( 'page', 'post', 'my_cpt' ); } );`

= Which field is used? =

Flexible content fields are detected. Most tools expect the field name `sections`.

= Are there known problems? =

Versions 1.0.0 and 1.0.1 can delete the sections of a page when it is saved in the classic editor. Use 1.0.2 or later. Smaller known problems are in docs/user-guide.md.

== Screenshots ==

1. ACF Revisions admin tools page with integrity check
2. ACF Sections diff in the WordPress revision comparison page

== Changelog ==

= 1.0.2 =
* Fix: saving in the classic editor no longer deletes the sections of the page
* Fix: edits on pages with few values are no longer undone
* Fix: `wp acf-revisions restore` refuses a revision without section data, and restores the layout list too
* Fix: backslashes are kept
* Flexible content fields with any name are detected
* Requires PHP 8.3 or later

= 1.0.1 =
* Fix: PHP error when viewing a post revision with long UTF-8 values

= 1.0.0 =
* Initial release
* Bridge hooks: copy ACF flexible content meta to/from revisions
* Snapshot field group before acf/import_field_group
* WP-CLI commands: check, snapshots, test_bridge
* Admin tools page with integrity check
* Uninstall cleanup

== Upgrade Notice ==

= 1.0.2 =
Fixes the loss of sections on save in the classic editor. Requires PHP 8.3.

= 1.0.0 =
Initial release.
