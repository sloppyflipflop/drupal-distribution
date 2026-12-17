<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard;

use Drupal\block_content\BlockContentInterface;
use Drupal\block_content\Entity\BlockContent;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\layout_builder\SectionComponent;

/**
 * Duplicates inline blocks from trusted server-side layout data.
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
   * Captures the current layout draft or a pinned saved revision.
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
    foreach ($this->paragraphFields($source) as $name => $items) {
      $children = [];
      foreach ($items as $item) {
        // Paragraphs duplicates its own descendants. Verify their identities
        // before handing the unsaved tree to the inline block plugin.
        $child = $item->entity->createDuplicate();
        $this->prepareChild($item->entity, $child, $copy, $name);
        $children[] = ['entity' => $child];
      }
      $copy->set($name, $children);
    }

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
    if (!str_starts_with($config['id'] ?? '', 'inline_block:')) {
      throw new \DomainException('Only inline blocks are supported.');
    }
    $draft = !empty($config['block_serialized']);
    if ($draft) {
      // Edited blocks may still carry their previous revision ID. Let the
      // core plugin resolve the current draft from trusted layout data.
      $class = BlockContent::class;
      $prefix = sprintf('O:%d:"%s":', strlen($class), $class);
      if (!is_string($config['block_serialized']) || !str_starts_with($config['block_serialized'], $prefix)) {
        throw new \DomainException('Invalid inline block draft.');
      }
      try {
        $component = new SectionComponent($this->uuid->generate(), 'content', $config);
        $block = $component->getPlugin()->build()['#block_content'] ?? NULL;
      }
      catch (\Throwable $exception) {
        throw new \DomainException('Cannot load the draft block.', 0, $exception);
      }
    }
    elseif (!empty($config['block_revision_id'])) {
      $block = $this->entities->getStorage('block_content')
        ->loadRevision($config['block_revision_id']);
    }
    else {
      throw new \DomainException('Missing block revision or draft.');
    }
    if (!$block instanceof BlockContentInterface || $block->isReusable()
      || $config['id'] !== 'inline_block:' . $block->bundle()
      || (isset($config['block_id']) && (string) $config['block_id'] !== (string) $block->id())) {
      throw new \DomainException('The original inline block revision is unavailable or inconsistent.');
    }
    $this->validateTree($block, $draft);
    return $block;
  }

  /**
   * Identifies owned Paragraph fields and rejects unknown reference types.
   */
  private function paragraphFields(ContentEntityInterface $entity): array {
    $owned = [];
    foreach ($entity->getFieldDefinitions() as $name => $field) {
      if ($field->getFieldStorageDefinition()->isBaseField() || $entity->get($name)->isEmpty()) {
        continue;
      }
      $target = $field->getSetting('target_type');
      if ($field->getType() === 'entity_reference_revisions' && $target === 'paragraph') {
        $owned[$name] = $entity->get($name);
      }
      elseif ($field->getType() === 'entity_reference_revisions'
        || ($target && !in_array($target, ['media', 'file', 'taxonomy_term', 'node'], TRUE))) {
        throw new \DomainException('Unsupported nested reference in ' . $name);
      }
    }
    return $owned;
  }

  /**
   * Checks draft children and saved revisions before duplication.
   */
  private function validateTree(ContentEntityInterface $entity, bool $draft, array $path = []): void {
    if (count($entity->getTranslationLanguages()) > 1) {
      throw new \DomainException('Translated content requires a translation-aware copy.');
    }
    if (isset($path[$entity->uuid()]) || count($path) > 16) {
      throw new \DomainException('Circular or excessively deep Paragraph reference.');
    }
    $path[$entity->uuid()] = TRUE;
    foreach ($this->paragraphFields($entity) as $name => $items) {
      foreach ($items as $item) {
        $child = $item->entity;
        if (!$child instanceof ContentEntityInterface || $child->getEntityTypeId() !== 'paragraph'
          || ($child->isNew() && !$draft)
          || (!$child->isNew() && !$item->target_revision_id)
          || (string) $child->id() !== (string) $item->target_id
          || (string) $child->getRevisionId() !== (string) $item->target_revision_id) {
          throw new \DomainException('Missing or mismatched Paragraph revision in ' . $name);
        }
        $this->validateTree($child, $draft, $path);
      }
    }
  }

  /**
   * Reparents new Paragraphs without saving them or updating the source.
   */
  private function prepareChild(ContentEntityInterface $source, ContentEntityInterface $copy, ContentEntityInterface $parent, string $field): void {
    if (!$copy->isNew() || $copy->id() !== NULL || $copy->uuid() === $source->uuid()
      || !method_exists($copy, 'setParentEntity')) {
      throw new \DomainException('Cannot safely duplicate Paragraphs in ' . $field);
    }
    $copy->setParentEntity($parent, $field);
    foreach ($this->paragraphFields($source) as $name => $items) {
      $duplicates = $copy->get($name);
      if ($duplicates->count() !== $items->count()) {
        throw new \DomainException('Incomplete Paragraph copy in ' . $name);
      }
      foreach ($items as $delta => $item) {
        $child = $duplicates->get($delta)->entity;
        if (!$child instanceof ContentEntityInterface) {
          throw new \DomainException('Missing Paragraph copy in ' . $name);
        }
        $this->prepareChild($item->entity, $child, $copy, $name);
      }
    }
  }

}
