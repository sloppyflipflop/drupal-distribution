<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard;

use Drupal\block_content\BlockContentInterface;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\layout_builder\SectionComponent;

/**
 * Duplicates saved inline blocks from trusted server-side layout data.
 *
 * Callers must check source and destination permissions and placement rules.
 * No entity is saved here. Layout Builder owns the destination save.
 */
final class InlineBlockDuplicator {

  /**
   * Constructs the duplicator.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entities,
    private readonly UuidInterface $uuid,
  ) {}

  /**
   * Captures a saved revision reference plus its component settings.
   *
   * @throws \DomainException
   *   If the source cannot be copied independently.
   */
  public function snapshot(SectionComponent $component): array {
    $data = $component->toArray();
    $this->loadSource($data['configuration']);
    return $data;
  }

  /**
   * Creates a fresh, unsaved component for each paste.
   *
   * @throws \DomainException
   *   If the snapshot cannot be restored.
   */
  public function duplicate(array $snapshot, string $region): SectionComponent {
    if ($region === '' || !is_array($snapshot['configuration'] ?? NULL)) {
      throw new \DomainException('Expected a block snapshot and a destination region.');
    }
    $config = $snapshot['configuration'];
    $source = $this->loadSource($config);
    $copy = $source->createDuplicate();
    $copy->setNonReusable();

    // Follow core InlineBlock's unsaved entity format. Never carry source IDs.
    $config['block_id'] = NULL;
    $config['block_revision_id'] = NULL;
    $config['block_serialized'] = serialize($copy);
    $component = new SectionComponent(
      $this->uuid->generate(),
      $region,
      $config,
      $snapshot['additional'] ?? [],
    );
    return $component->setWeight($snapshot['weight'] ?? 0);
  }

  /**
   * Validates both at copy time and on every subsequent paste.
   */
  private function loadSource(array $config): BlockContentInterface {
    if (!str_starts_with($config['id'] ?? '', 'inline_block:')
      || empty($config['block_revision_id']) || !empty($config['block_serialized'])) {
      throw new \DomainException('Only saved inline blocks are supported.');
    }
    $block = $this->entities->getStorage('block_content')
      ->loadRevision($config['block_revision_id']);
    if (!$block instanceof BlockContentInterface || $block->isReusable()
      || $config['id'] !== 'inline_block:' . $block->bundle()
      || (isset($config['block_id']) && (string) $config['block_id'] !== (string) $block->id())) {
      throw new \DomainException('The original inline block revision is unavailable or inconsistent.');
    }
    if (count($block->getTranslationLanguages()) > 1) {
      throw new \DomainException('Translated blocks require a translation-aware copy.');
    }

    // Reject owned children until a dedicated nested copier is available.
    foreach ($block->getFieldDefinitions() as $name => $field) {
      if ($field->getFieldStorageDefinition()->isBaseField() || $block->get($name)->isEmpty()) {
        continue;
      }
      $target = $field->getSetting('target_type');
      if ($field->getType() === 'entity_reference_revisions'
        || ($target && !in_array($target, ['media', 'file', 'taxonomy_term', 'node'], TRUE))) {
        throw new \DomainException('Unsupported nested reference in ' . $name);
      }
    }
    return $block;
  }

}
