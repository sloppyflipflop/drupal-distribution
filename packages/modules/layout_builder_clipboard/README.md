# Layout Builder Clipboard

Copy a saved or draft inline block from its pencil menu. Paste independent
copies into permitted regions on the same page or another page. Each editor
has one private clipboard. Copying another block replaces the previous item.
Section copying is planned.

## Installation

Requires Drupal 10.6 with Layout Builder and Block Content. Place this
directory under the site's custom modules directory and enable
`layout_builder_clipboard`. The module has no dependency on Playground
Isolation. Use a development site to verify field compatibility.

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
Use the pencil menu to copy a supported inline block.

Run from the repository root with development dependencies installed.

```sh
ddev exec vendor/bin/phpunit -c /var/www/html/docroot/core/phpunit.xml.dist docroot/modules/custom/layout_builder_clipboard/tests/src/Unit
```

## Inline blocks

The `layout_builder_clipboard.inline_block_duplicator` service accepts trusted
Layout Builder components after the caller checks permissions. Store the result
of `snapshot($component)` with `put('block', $snapshot)`. Each call to
`duplicate($snapshot, $region)` creates a new unsaved component. Saved blocks require their source
revision. Pending changes use the draft captured at copy time. Media and linked nodes remain shared. This
milestone excludes reusable blocks, translated blocks and
non-Paragraph revision references. No page is modified by this service.

Run both unit and kernel tests in DDEV using Drupal's isolated test tables.
The Paragraph integration tests require Paragraphs and Entity Reference
Revisions in the development environment, as provided by Webspark.

```sh
ddev exec env SIMPLETEST_DB=mysql://db:db@db/db vendor/bin/phpunit -c /var/www/html/docroot/core/phpunit.xml.dist docroot/modules/custom/layout_builder_clipboard/tests/src
```

## Copy block in Layout Builder

Rebuild caches with `ddev drush cr`. Open the Layout tab of a saved page
as an editor who can update the page, edit its layout, access contextual
links and create and edit custom blocks. Add a Quote block and submit the block form.
Leave the layout unsaved. Choose **Copy block** in the block's
pencil menu. The action sends a protected POST, closes the menu and announces
the result without a side panel. Opening the link directly still displays a
standard confirmation form. A GET request never changes the clipboard.

Check a fresh browser session if an old contextual menu is still cached.
Shared library blocks should have no copy action.
Unsupported references are rejected at submission. The clipboard stores a draft or
revision reference and checks the source layout again on paste. Test on a local sandbox only.

## Paste an inline block

Copy the draft Quote block. Choose **Paste block**
beside **Add block** in the desired region. Each paste stages a fresh copy.
Repeat on another page or paste twice, then select **Save layout**. Edit one
copy and confirm the other blocks retain their text. Test **Discard changes**
on a separate paste. A forbidden destination must reject the operation.
The server checks the source again, so copy again if the source moved.
Tabs can share an availability notification without broadcasting block data.
Reload a previously open destination tab if the browser lacks BroadcastChannel.

## Embedded Paragraphs

When Paragraphs is installed, saved revision references to Paragraphs (including
Webspark anchor menu settings and tooltips) are copied as new entities. No
field names are hardcoded. The copy is staged until Save layout. Existing
media references remain shared. Translated content, missing revisions,
cycles, trees deeper than 16 levels and unrecognized ownership are unsupported.

Test with a saved text block, first with an empty tooltip and then with one
populated. Paste twice and save. Edit a copied tooltip and verify the original
and other copy remain unchanged. Check any manually assigned HTML anchor IDs
for uniqueness before publishing. The module does not rename HTML anchors.

## Compatibility with new block types

The Copy block action uses the inline block plugin family. New inline block
types qualify automatically once the block form is submitted. Page fields,
shared library blocks and other plugin families need separate copy semantics.

Run this read-only check from the project root after updating Webspark.

```sh
ddev drush php:script /var/www/html/docroot/modules/custom/layout_builder_clipboard/tests/scripts/check-inline-types.php
```

The check compares installed block types with registered inline plugins and
tests the menu rule with synthetic draft and saved configurations. It does
not test editor permissions, actual menu rendering or field duplication.
For each new type, also copy a populated draft, paste twice, save the layout
and verify that editing one copy leaves the original and other copy intact.

## Updating contextual menus

When changing copy link markup or access rules, increment
`ClipboardMenu::MENU_VERSION` and rebuild Drupal caches. Eligible blocks
then use a new contextual link ID on the next layout load. Existing content
requires no migration. Keep the version stable for unrelated releases.
