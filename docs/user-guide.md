# User guide

For site administrators. For hooks and stored data, see [hooks.md](hooks.md) and [architecture.md](architecture.md).

> **Do not use 1.0.0 or 1.0.1 on a live site that edits pages in the classic editor.** Saving a page can delete its section data. Use 1.0.2 or later. See [Known problems](#known-problems).

## What it does

ACF Flexible Content stores each section in post meta such as `sections_0_title`. The plugin keeps copies of that data so it can be compared and brought back:

| Data | Copy is made | Kept |
| --- | --- | --- |
| Sections of pages and posts | With each WordPress revision | As many as WordPress keeps revisions |
| Sections before a save | On every ACF save. Rows that lose all their values during the save are put back | The last one per post |
| Fields of ACF options pages | Before every save of an options page | The last 20 |
| Field groups with flexible content | When a field group is imported | The last 10 |

ACF PRO already copies its fields to revisions and brings them back on restore. What this plugin adds is the summary, the command line tools, the options page copies and the checks around saving.

Most tools read only a flexible content field named **`sections`**. Copying to revisions also works for other names.

## Install

Needs WordPress 6.4+, PHP 8.3+ (1.0.0 and 1.0.1: 7.4+) and ACF PRO 6.0+. Upload the plugin folder to `wp-content/plugins` and activate it. Without ACF PRO it refuses to activate. There are no settings.

The plugin is not on WordPress.org.

## In the admin

- **Revisions screen:** an **ACF Sections** row lists the layouts and values of each section. Long values are cut at 80 characters.
- **Edit screen:** a notice appears when the section data differs from the latest revision in 3 or more keys, for example after a change by WP-CLI or SQL.
- **Tools → ACF Revisions:** runs the integrity check, with or without fixing.

## Bring data back

Export the database first.

**From a revision, in the admin:** open the revision and click **Restore This Revision**.

**From a revision, with WP-CLI:**

```bash
wp acf-revisions revisions 34
```

```bash
wp acf-revisions revisions 34 6732
```

```bash
wp acf-revisions restore 6732
```

The first command lists the revisions of post 34, the second shows what differs from the post now, the third restores. It refuses a revision without section data. The sections from before the restore are kept in the option `_acfr_restore_backup_<post_id>`. In 1.0.0 and 1.0.1 this command has [two problems](#in-100-and-101).

**An options page:**

```bash
wp acf-revisions options
```

```bash
wp acf-revisions options restore -1
```

`-1` is the newest copy. Use negative numbers: with more than 10 copies, the index in the list is not the index that is restored. The present values are not copied before the restore.

**A field group:** `wp acf-revisions snapshots` lists the copies. There is no restore command, and the copy is made after ACF has written the import, so it holds the new version, not the old one.

## Commands

| Command | Does |
| --- | --- |
| `check [--post_id=<id>] [--verbose] [--fix]` | Integrity check of published posts and pages |
| `revisions <post_id> [<revision_id>] [--limit=<n>] [--format=<format>]` | List revisions, or compare one with the post |
| `restore <revision_id>` | Restore sections from a revision |
| `options [list]`, `options restore <index>` | List or restore options page copies |
| `snapshots` | List field group copies |
| `test_bridge <post_id>` | Show the section data of a post and check it. Changes nothing |

All start with `wp acf-revisions`. The name is `test_bridge`, with an underscore.

## Integrity check

| Result | Meaning |
| --- | --- |
| `missing_sections_ref` | The post has no `_sections` key. Also reported for every post that does not use flexible content |
| `orphaned_value` | A section value has no reference key, so ACF may not know which field it belongs to |

**Fix** only adds `_sections`, and adds it to every published post without one, also those without sections. On a site with more than one flexible content field the added key can be of the wrong field. Prefer `check --post_id=<id> --fix` for a page you know uses sections.

## Known problems

### In 1.0.0 and 1.0.1

Fixed in 1.0.2:

| Problem | What to do |
| --- | --- |
| Saving in the classic editor deletes the sections of the page. The new revision still has them | Deactivate the plugin, then see [Recover deleted sections](#recover-deleted-sections) |
| On pages with 2 or more sections and 5 values or fewer in total, edits are undone on save | Deactivate the plugin |
| `restore` with a revision without section data removes the present sections | Compare first with `revisions <post_id> <revision_id>` |
| `restore` leaves out the list of layouts | Restore in the admin |

### Not fixed yet

| Problem | What to do |
| --- | --- |
| When the plugin blocks a save that would lose sections, a PHP error appears in place of the message. The sections are kept | Go back, reload the page and check the field group before saving again |
| With more than 10 options page copies, `options` lists a wrong index | Restore with negative numbers |
| The integrity check reports posts without sections, and the fix writes to them | Use `--post_id` |

All findings: [review of 25 December 2026](reports/2026-12-25-review.md).

### Recover deleted sections

Export the database, **deactivate the plugin first**, then restore the latest revision that still has the sections. The admin does not allow restoring the latest revision, so use WP-CLI. For post 34:

```bash
wp post list --post_type=revision --post_status=inherit --post_parent=34 --fields=ID,post_date --orderby=ID --order=DESC
```

```bash
wp eval 'wp_restore_post_revision( 6732 );'
```

Replace 6732 with the revision ID. ACF PRO must be active: it copies the fields back. Do not use `wp acf-revisions restore` of 1.0.0 or 1.0.1 here, it leaves out the list of layouts.

## Remove

Deactivating keeps all data. Deleting the plugin removes the field group copies and the copies made before a save. It leaves the options page copies, restore backups and logs in `wp_options`, see [Stored data](architecture.md#stored-data).
