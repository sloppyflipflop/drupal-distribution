# Developing Layout Builder Clipboard

Run the commands below from the Webspark Toolkit repository root with
DDEV running. The sandbox includes Paragraphs and Entity Reference
Revisions, which the tests use to check content nested inside a block.

## Run the tests

```sh
ddev exec env SIMPLETEST_DB=mysql://db:db@db/db \
  /var/www/html/vendor/bin/phpunit \
  -c /var/www/html/docroot/core/phpunit.xml.dist \
  --testdox \
  /var/www/html/docroot/modules/custom/layout_builder_clipboard/tests/src
```

Use absolute paths inside the container so PHPUnit can find the configuration
when it starts a separate process for a kernel test.

Check PHP coding standards separately from JavaScript formatting.

```sh
ddev exec vendor/bin/phpcs \
  --standard=Drupal,DrupalPractice \
  --extensions=php,module,inc,install,profile,theme \
  packages/modules/layout_builder_clipboard/
```

## Test a block type

After updating Webspark, run this read-only check.

```sh
ddev drush php:script \
  /var/www/html/docroot/modules/custom/layout_builder_clipboard/tests/scripts/check-inline-types.php
```

`ELIGIBLE` means the block type meets the menu rule for sample saved and
draft blocks. The check doesn't open a browser, check a real editor's
permissions or copy populated fields.

1. As an editor, add a block and fill in its optional fields. For Text
   Content, try once with a tooltip and once without one.
2. Copy the draft before saving the layout. Paste twice, including once
   on another page. Save both layouts and reload them.
3. Edit the tooltip on one copy. Save and reload. The other copy and the
   original should still show the first value.
4. Repeat with a saved block. Discard the destination changes and confirm
   that the new paste disappears.
5. Try a region that disallows this block. The layout should stay unchanged.
   Check that a second editor can't paste from the first editor's clipboard.

## How copying works

[CopyBlockForm](src/Form/CopyBlockForm.php) checks the editor's access and
looks up the block in the current layout draft. The pencil menu sends a
protected POST request. Opening the fallback form alone leaves the clipboard
unchanged.

[ClipboardStorage](src/ClipboardStorage.php) uses Drupal's private temporary
storage. The `layout_builder_clipboard.storage` service stores one item per
editor. Call `put('block', $snapshot)` with trusted server data. Calling
`get()` leaves the item available for another paste. Use `clear()` to remove
it. Drupal manages expiration. Callers must check access separately.

[InlineBlockDuplicator](src/InlineBlockDuplicator.php) captures a draft or
a reference to a saved revision with `snapshot($component)`. Each call to
`duplicate($snapshot, $region)` creates a new unsaved block and copies its
supported Paragraphs. The saved revision must remain available. Media,
files, taxonomy terms and linked pages remain shared.

The duplicator rejects missing or mismatched revisions, circular references,
Paragraphs nested more than 16 levels deep, translated content and references
it can't safely duplicate. Inspect the field type and target before adding
support for a new reference.

[PasteBlockController](src/Controller/PasteBlockController.php) checks access
to the source again and verifies that the destination allows the block. It
updates the layout preview. Drupal saves the new content when the editor
selects **Save layout**.

## Update the pencil menu

When changing copy link markup or access rules, increment
`ClipboardMenu::MENU_VERSION` in [ClipboardMenu.php](src/Render/ClipboardMenu.php)
and run `ddev drush cr`. This gives the browser a fresh menu identifier on
the next layout load. Leave the version unchanged for unrelated changes.
