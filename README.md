# ACF Revisions

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/acf-revisions)](https://wordpress.org/plugins/acf-revisions/)
[![Plugin Check](https://github.com/codetot-web/acf-revisions/actions/workflows/plugin-check.yml/badge.svg)](https://github.com/codetot-web/acf-revisions/actions/workflows/plugin-check.yml)
[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0)

Bridge hooks that save ACF Flexible Content field values and reference keys into WordPress post revisions, enabling recovery after accidental data loss.

> **Warning:** version 1.0.0 can delete the sections of a page when it is saved in the classic editor. Do not use it on a live site. The fix is on `main` and not released yet. See [Known problems](docs/user-guide.md#known-problems).

## The Problem

ACF Flexible Content fields store data using dynamic post meta keys:

| Layer | Example | Purpose |
|-------|---------|---------|
| Field values | `sections_0_title`, `sections_1_image` | Actual content |
| Ref keys | `_sections_0_title`, `_sections_1_image` | Map field → field definition |
| Group ref | `_sections` | Field group reference |

WordPress itself does not copy these dynamic keys to revisions. ACF PRO does, but it has no copies of options pages, no summary of section changes and no command line tools for them.

## The Solution

This plugin hooks into WordPress's revision system to copy ACF Flexible Content meta keys to/from revision posts:

- On **revision creation** (`_wp_put_post_revision`) — copies all `sections_%` and `_sections_%` meta
- On **revision restore** (`wp_restore_post_revision`) — restores all meta and clears ACF cache
- On **field group import** (`acf/import_field_group`) — keeps a copy of the field group

## Features

- **Revisions:** sections are copied with each revision and shown as an **ACF Sections** row on the revisions screen
- **Options pages:** the last 20 states, listed and restored with WP-CLI
- **Guard and recovery:** stops or repairs a save that loses most sections
- **Drift notice:** tells when section data was changed outside the admin
- **Integrity check:** finds missing reference keys, in the admin and with WP-CLI
- No settings and no custom tables

Most tools expect a flexible content field named `sections`.

## Requirements

- WordPress 6.4+
- ACF Pro 6.0+
- PHP 8.3+

## Installation

1. Upload `acf-revisions` to `/wp-content/plugins/`
2. Activate via Plugins screen
3. Requires ACF Pro to be active

## WP-CLI Commands

```bash
# Run integrity check on all published posts and pages
wp acf-revisions check

# Check and auto-fix issues
wp acf-revisions check --fix

# Check a specific post
wp acf-revisions check --post_id=123

# List field group snapshots
wp acf-revisions snapshots

# Show and check the section data of a post
wp acf-revisions test_bridge 123

# List revisions of a post, or compare one with the post
wp acf-revisions revisions 123
wp acf-revisions revisions 123 456

# Restore sections from a revision
wp acf-revisions restore 456

# List or restore options page copies
wp acf-revisions options
wp acf-revisions options restore -1
```

## Filters

```php
// Post types to watch (default: page, post). Add it in a plugin or mu-plugin.
add_filter( 'acfr_post_types', function( $types ) {
    $types[] = 'my_cpt';
    return $types;
} );
```

All hooks: [docs/hooks.md](docs/hooks.md).

## Documentation

- [User guide](docs/user-guide.md)
- [Architecture](docs/architecture.md)
- [Hooks and API](docs/hooks.md)
- [Development and release](docs/development.md)
- [Review, 25 December 2026](docs/reports/2026-12-25-review.md)

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Author

- **Author:** CODE TOT JSC ([codetot.com](https://codetot.com))
- **Co-Author:** Khôi Nguyễn ([github.com/khoipro](https://github.com/khoipro))

## License

GPL v2 or later
