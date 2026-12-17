<?php

/**
 * @file
 * Checks menu eligibility using synthetic components for installed bundles.
 */

use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder_clipboard\Render\ClipboardMenu;

$definitions = \Drupal::service('plugin.manager.block')->getDefinitions();
$types = \Drupal::entityTypeManager()->getStorage('block_content_type')->loadMultiple();
ksort($types);
$failures = 0;
foreach ($types as $bundle => $type) {
  $id = 'inline_block:' . $bundle;
  if (!isset($definitions[$id])) {
    printf("NO INLINE PLUGIN  %s\n", $bundle);
    $failures++;
    continue;
  }

  // The menu checks for the presence of data. Never load synthetic revisions.
  $uuid = \Drupal::service('uuid')->generate();
  $draft = new SectionComponent($uuid, 'content', [
    'id' => $id,
    'block_serialized' => 'pending',
  ]);
  $saved = new SectionComponent($uuid, 'content', [
    'id' => $id,
    'block_revision_id' => 1,
  ]);
  $eligible = ClipboardMenu::isInlineBlockSource($draft) && ClipboardMenu::isInlineBlockSource($saved);
  printf("%-16s  %s\n", $eligible ? 'ELIGIBLE' : 'CHECK MENU', $bundle);
  if (!$eligible) {
    $failures++;
  }
}
printf("%d installed block types, %d to review.\n", count($types), $failures);
