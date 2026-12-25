# Architecture

Describes the `main` branch at `de6cb9a`. Tag `v1.0.0` is `4f9a5b8`; later commits added the detection of field names, without a new version number.

| File | Role |
| --- | --- |
| `acf-revisions.php` | Header, constants, start on `plugins_loaded`, activation check for ACF PRO 6.0+ |
| `includes/class-acf-revisions.php` | `ACFR_Plugin`: singleton that creates the parts below |
| `includes/class-acf-revisions-bridge.php` | `ACFR_Bridge`: field detection, copy, restore, guard, recovery, integrity check |
| `includes/class-acf-revisions-options.php` | `ACFR_Options_Bridge`: copies of options pages |
| `includes/class-acf-revisions-admin.php` | `ACFR_Admin`: Tools page, revision row, drift notice. Admin only |
| `includes/class-acf-revisions-cli.php` | `ACFR_CLI` and `acfr_restore_revision()`. WP-CLI only |
| `includes/helpers.php` | `acfr_get_bridge()`, `acfr_get_options()` |
| `uninstall.php` | Removes part of the stored data |

No custom tables, REST routes, AJAX actions, cron events or settings.

## Which meta keys count

`is_flex_meta_key()` decides for copying and for restoring in the admin:

1. `detect_flex_fields()` takes the top level `flexible_content` fields of all registered field groups. If there are none, it searches `wp_postmeta` for ACF references. That search accepts any ACF field, not only flexible content. The result is kept for the request.
2. `get_valid_sub_field_names()` lists the sub field names of all layouts. Repeaters and nested flexible content are followed, with row numbers written as `N`. Group fields are not followed.
3. A key counts when it is the field itself, or when its name without row numbers is in the list. Without a list, the prefix is enough.

These parts ignore the detection and use the name `sections`: integrity check, guard threshold, automatic recovery, revision row, drift notice threshold, and the `revisions` and `restore` commands.

## A save

| Step | Hook and priority | Method |
| --- | --- | --- |
| Guard | `acf/save_post` 1 | `guard_before_save()` |
| Copy of the present state | `acf/save_post` 5 | `snapshot_on_acf_save()`, or `snapshot_before_save()` for options pages |
| ACF writes the values | `acf/save_post` 10 | ACF |
| Recovery | `acf/save_post` 20 | `auto_restore_if_data_loss()` |
| Copy to the revision | `_wp_put_post_revision` 10 | ACF first, then `copy_acf_meta_to_revision()` |

- **Guard:** classic editor only. Stops the save when `sections` has 2 or more rows and 10 or more values, and fewer than half of the rows are submitted with content. No filled row at all counts as clearing on purpose.
- **Recovery:** when `sections` has 2 or more rows and 5 values or fewer after the save, all `sections_*` keys are put back from `_acfr_before`. The count is not compared with the count before the save.

## A restore

In the admin, `wp_restore_post_revision` runs `restore_acf_meta_from_revision()`: remove the present keys, copy those of the revision, add `_sections` when missing, reset the ACF stores. A revision without section data changes nothing.

`wp acf-revisions restore` has its own code, `acfr_restore_revision()`. It first saves the present keys to an option. It matches `sections_*` and `_sections*`, so the layout list `sections` is not restored, and it does not stop when the revision has no section data.

## ACF PRO does the same work

ACF PRO copies its fields to the revision on `_wp_put_post_revision` and back on `wp_restore_post_revision` (`includes/revisions.php`, read in ACF PRO 6.2.7). Both run before this plugin. Two things follow:

- After an ACF save the revision already holds the section keys when this plugin starts copying.
- `delete_post_meta()` in WordPress replaces a revision ID with the ID of its parent. `delete_acf_section_meta( $revision_id )` therefore deletes from the **live post**. Code that works on a revision must use `delete_metadata( 'post', ... )`.

## Stored data

| Name | Type | Content | Removed on uninstall |
| --- | --- | --- | --- |
| `_acfr_before` | post meta | Sections before the last ACF save | Yes |
| `_acfr_field_group_backups` | option | Last 10 field group copies, newest first | Yes |
| `acfr_result` | transient, 60 seconds | Result for the Tools page | Yes |
| `_acfr_options_backups` | option | Last 20 options page copies, oldest first | No |
| `_acfr_restore_backup_<post_id>` | option | Sections before `wp acf-revisions restore`. No command reads it | No |
| `_acfr_auto_restore_log`, `_acfr_auto_restore_failed` | option | Last automatic recovery, last one that was not possible | No |

Section keys are also stored as meta of revision posts and disappear with the revision.
