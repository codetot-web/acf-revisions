# Development

GitHub `codetot-web/acf-revisions`, branch `main`. Work on a branch and open a pull request.

## Setup and tests

Place a clone in `wp-content/plugins/acf-revisions` on a throwaway site with ACF PRO. There is nothing to build.

There are no automated tests. The **Plugin Check** workflow, despite its name, only lists files, checks PHP syntax and prints the plugin header.

Before a release, check by hand on a site with a flexible content field named `sections`, containing a repeater and a group:

- [ ] Classic editor: save twice, the page still has all sections and each revision has its own
- [ ] Block editor: the same
- [ ] A page with 2 sections and 2 values: an edit stays after saving
- [ ] Restore an older revision with another number of sections, in the admin and with WP-CLI
- [ ] A save that drops more than half of the sections shows the message, not a PHP error
- [ ] Options page: more than 10 copies, restore an older one

## Release

1. Set the version in `acf-revisions.php` (header and `ACFR_VERSION`), `Stable tag` in `README.txt`, and both changelogs.
2. Merge to `main`, tag `v<version>` and publish a GitHub release.

Publishing a release also starts **Deploy to WordPress.org**. It failed for 1.0.0, and the plugin was not on WordPress.org on 25 December 2026. Until it is accepted there, expect that run to fail.
