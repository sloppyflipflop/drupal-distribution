# Layout Builder Clipboard

Layout Builder Clipboard lets you copy and paste components on the same
page or across different pages on your site.

I built this module so I could reuse a design without recreating each
component from scratch. In Drupal Layout Builder, these components are
called blocks.

## What you can do

- Copy a new block before you save the page layout.
- Paste the same block as many times as you need.
- Keep the block's content and settings, then edit each copy separately.

**Status** — Experimental. Test the types of blocks you use on a development
site before using this module on a live site.

[Installation](#installation) · [Troubleshooting](#troubleshooting) · [Developer guide](DEVELOPMENT.md)

## Copy and paste a block

1. Open the **Layout** tab on an existing page.
2. Find a block or add a new one. If you're adding a block, finish the
   block form first. You can leave the page layout unsaved.
3. Open the block's pencil menu and select **Copy block**. Wait for the
   message confirming that the block was copied.
4. Find the spot where you want the copy. To paste on another page, open
   that page's **Layout** tab in a second browser tab.
5. Select **Paste block** beside **Add block**. The copy appears in the
   layout preview. You can paste it again in another spot.
6. Select **Save layout** on each page where you want to keep your changes.

Your clipboard is private and temporary. Copying another block replaces
the previous one. If you change the original after copying it, copy it
again to pick up the changes.

## What changes when you edit a copy?

If you paste a Quote block and change the speaker's name, the original
block still shows the first speaker's name.

Both blocks can still use the same image from the media library. Choosing
a different image in one block only changes that block. Editing the shared
image itself can affect every page that uses it.

If you set an anchor ID so visitors can jump to a block, give each copy on
that page a unique ID. The clipboard preserves the ID you entered.

## Requirements

- Drupal 10.6 with Layout Builder and Block Content enabled.
- A page with its own editable layout.
- Permission to edit the page and layout, use contextual links (the pencil
  menu), and create and edit custom blocks.

The module supports inline blocks, which are blocks created directly
in a page layout. It doesn't copy page fields, reusable blocks from the
block library, translated blocks or entire sections.

## Installation

If you already have the Webspark Toolkit sandbox running, skip to step 3.
For another Drupal site, use the module's source directory or the ZIP below.

1. Open the Webspark Toolkit folder in your terminal. Run this command
   to create a ZIP of the most recently committed version of the module.

   ```sh
   git archive --format=zip --output=layout_builder_clipboard.zip \
     HEAD:packages/modules layout_builder_clipboard
   ```

2. Extract the ZIP into your site's custom modules directory. In Webspark,
   the module's info file should be at
   `docroot/modules/custom/layout_builder_clipboard/layout_builder_clipboard.info.yml`.
3. On your site, open **Extend**, select **Layout Builder Clipboard**
   and choose **Install**. In the Toolkit sandbox, you can
   run these commands from the repository root instead.

   ```sh
   ddev drush en layout_builder_clipboard -y
   ddev drush cr
   ```

4. Open a page's **Layout** tab and check that **Copy block** appears in
   the pencil menu of an inline block.

## Troubleshooting

### I don't see Copy block

Check that you're editing a page's layout and that the block is an inline
block. If the pencil menu itself is missing, ask a site administrator to
check your permissions. After a module update, reload the layout and try
a new browser session if the menu still looks outdated.

### I don't see Paste block

Check for a successful copy message. If the other page was already
open in another tab, reload it after saving any changes you want to keep.

### Drupal won't let me paste

If the original block moved, copy it again from its current location.
If the page limits where you can add that type of block, try another
part of the page. If Drupal reports unsupported content,
[check the block's fields](DEVELOPMENT.md#test-a-block-type).

## Uninstall

In the Toolkit sandbox, run the following command and review the list
of modules Drupal proposes to remove before confirming.

```sh
ddev drush pm:uninstall layout_builder_clipboard
```
