<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard\Render;

use Drupal\Core\Security\TrustedCallbackInterface;
use Drupal\Core\Url;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionStorageInterface;

/**
 * Varies contextual link IDs when the copy action becomes available.
 */
final class ClipboardMenu implements TrustedCallbackInterface {

  /**
   * Bump when copy link markup or access rules change between releases.
   */
  private const MENU_VERSION = '1';

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['preRender'];
  }

  /**
   * Checks component state only. Route access still enforces permissions.
   */
  public static function isInlineBlockSource(SectionComponent $component): bool {
    $config = $component->toArray()['configuration'];
    return str_starts_with($config['id'] ?? '', 'inline_block:')
      && (!empty($config['block_revision_id']) || !empty($config['block_serialized']));
  }

  /**
   * Adds metadata after core builds each block's contextual links.
   */
  public static function preRender(array $element): array {
    $storage = $element['#section_storage'] ?? NULL;
    if (!$storage instanceof SectionStorageInterface || $storage->getStorageType() !== 'overrides'
      || !isset($element['layout_builder'])) {
      return $element;
    }

    $sections = $storage->getSections();
    foreach ($element['layout_builder'] as &$row) {
      if (!isset($row['layout-builder__section'])) {
        continue;
      }
      $layout = &$row['layout-builder__section'];
      $delta = $layout['#attributes']['data-layout-delta'] ?? NULL;
      if (!isset($sections[$delta])) {
        continue;
      }
      foreach ($layout as $region => &$content) {
        if (!is_array($content) || !isset($content['layout_builder_add_block']['link'])) {
          continue;
        }
        if (!\Drupal::currentUser()->hasPermission('create and edit custom blocks')) {
          continue;
        }
        $url = Url::fromRoute('layout_builder_clipboard.paste_block', [
          'section_storage_type' => $storage->getStorageType(),
          'section_storage' => $storage->getStorageId(),
          'delta' => $delta,
          'region' => $region,
        ]);
        $content['layout_builder_add_block']['paste'] = [
          '#type' => 'html_tag',
          '#tag' => 'button',
          '#value' => t('Paste block'),
          '#attributes' => [
            'class' => ['js-lbc-paste'],
            'type' => 'button',
            'hidden' => TRUE,
            'data-paste-url' => $url->toString(),
          ],
        ];
      }
      unset($content);
      foreach ($sections[$delta]->getComponents() as $uuid => $component) {
        $region = $component->getRegion();
        if (!isset($layout[$region][$uuid]['#contextual_links']['layout_builder_block'])) {
          continue;
        }
        $links = &$layout[$region][$uuid]['#contextual_links']['layout_builder_block'];
        // Keep draft links separate from cached menus for saved revisions.
        $links['metadata']['clipboard'] = 'unavailable';
        if (self::isInlineBlockSource($component)) {
          $links['metadata']['clipboard_version'] = self::MENU_VERSION;
          $config = $component->toArray()['configuration'];
          $links['metadata']['clipboard'] = empty($config['block_serialized']) ? 'quick' : 'draft';
        }
        unset($links);
      }
      unset($layout);
    }
    unset($row);
    return $element;
  }

}
