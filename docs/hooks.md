# Hooks and API

The names `acf_revisions_post_types` and `acf_revisions_field_group_key` in older texts were never in the released code.

## Filters

`acfr_post_types( string[] $post_types )`: post types to watch. Default `page` and `post`.

```php
add_filter( 'acfr_post_types', function ( $types ) {
	$types[] = 'service';
	return $types;
} );
```

`acfr_options_prefixes( string[] $prefixes )`: start of the option names to copy for ACF options pages. Default `options_`. Only options with an ACF reference are copied.

```php
add_filter( 'acfr_options_prefixes', function ( $prefixes ) {
	$prefixes[] = 'theme_settings_';
	return $prefixes;
} );
```

Both are read once, on `plugins_loaded` priority 10. Add them in a plugin or mu-plugin that runs before that: in the `functions.php` of a theme it is too late.

There is no filter for the flexible content field. It is detected.

## Actions

| Action | Runs |
| --- | --- |
| `acfr_loaded` | After the plugin has started |
| `acfr_meta_changed( int $post_id, string $meta_key, int $post_id )` | After an existing section key of a watched post was updated. Not when a key is added or deleted. The third argument repeats the post ID |

## PHP

| Call | Returns |
| --- | --- |
| `acfr_get_bridge()` | `ACFR_Bridge` or `null` |
| `acfr_get_options()` | `ACFR_Options_Bridge` or `null` |
| `acfr_restore_revision( int $revision_id )` | Number of keys copied. Throws `InvalidArgumentException` when the ID is not a revision or has no section data. Only defined under WP-CLI |

`ACFR_Bridge`:

| Method | Returns |
| --- | --- |
| `detect_flex_fields()` | Flexible content fields: `name`, `key`, `source`, `group_key` |
| `is_flex_meta_key( $meta_key )` | Whether a key belongs to such a field |
| `get_acf_section_meta( $post_id )` | Section keys and values of a post or revision |
| `diff_against_latest_revision( $post_id )` | `added`, `removed`, `changed`, `revision_id` |
| `integrity_check( $args )` | `issues`, `fixed`, `total`. Arguments: `post_id`, `fix` |
| `delete_acf_section_meta( $post_id )` | Nothing. Deletes the section keys of a post or revision. In 1.0.0 and 1.0.1, given a revision, it deletes from the parent post |

`ACFR_Options_Bridge`:

| Method | Returns |
| --- | --- |
| `get_tracked_option_values()` | Option names and raw values |
| `list_snapshots( $limit = 10 )` | `backups`, `option_keys`, `tracked_prefixes` |
| `restore_snapshot( $index )` | Number of options restored. `0` is the oldest, `-1` the newest |

`ACFR_Plugin::get_post_types()` ends in a PHP error, because it reads a private property.
