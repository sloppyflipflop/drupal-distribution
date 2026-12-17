# Layout Builder Clipboard

An independent Drupal module developed in a Webspark sandbox. The current
milestone adds saved inline block duplication. Enabling the module
does not add editor controls or change existing layouts.

## Verify in the sandbox

From the project root, run these commands with DDEV running.

```sh
ddev drush cr
ddev drush pm:list --type=module --format=list | grep -Fx layout_builder_clipboard
ddev drush en layout_builder_clipboard -y
ddev drush pm:list --type=module --status=enabled --format=list | grep -Fx layout_builder_clipboard
```

Both list commands should print `layout_builder_clipboard`. The first checks
discovery. The second checks that the module is enabled.

## Planned behavior

Each editor can copy one block or section at a time and paste it repeatedly
within the same site. Each paste should create independent editable content
while preserving references to shared media. The module should work without
the sandbox's Playground Isolation module.

## Uninstall

```sh
ddev drush pm:uninstall layout_builder_clipboard
```

## Private storage

The service `layout_builder_clipboard.storage` keeps one temporary item per
editor. Call `put('block', $snapshot)` or `put('section', $snapshot)` with a
nonempty array from trusted server code. Reads via `get()` do not consume the
item. Call `clear()` to remove it. Drupal manages expiration. This service
does not grant permission to copy content or validate Layout Builder fields.
The editor controls are still pending.

Run from the repository root with development dependencies installed.

```sh
ddev exec vendor/bin/phpunit -c /var/www/html/docroot/core/phpunit.xml.dist docroot/modules/custom/layout_builder_clipboard/tests/src/Unit
```

## Saved inline blocks

The `layout_builder_clipboard.inline_block_duplicator` service accepts trusted
Layout Builder components after the caller checks permissions. Store the result
of `snapshot($component)` with `put('block', $snapshot)`. Each call to
`duplicate($snapshot, $region)` creates a new unsaved component. The source
revision must remain available. Media and linked nodes remain shared. This
milestone excludes reusable blocks, unsaved edits, translated blocks and
populated revision-reference fields. No page is modified by this service.

Run both unit and kernel tests in DDEV using Drupal's isolated test tables.

```sh
ddev exec env SIMPLETEST_DB=mysql://db:db@db/db vendor/bin/phpunit -c /var/www/html/docroot/core/phpunit.xml.dist docroot/modules/custom/layout_builder_clipboard/tests/src
```
