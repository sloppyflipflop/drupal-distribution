<?php

declare(strict_types=1);

namespace Drupal\Tests\layout_builder_clipboard\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\SectionComponent;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;

/**
 * Verifies Webspark-style text blocks with owned Paragraph revisions.
 *
 * @group layout_builder_clipboard
 */
final class ParagraphCopyTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'file',
    'block',
    'block_content',
    'layout_discovery',
    'contextual',
    'layout_builder',
    'entity_reference_revisions',
    'paragraphs',
    'layout_builder_clipboard',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'file', 'paragraph', 'block_content'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('layout_builder', ['inline_block_usage']);
    ParagraphsType::create(['id' => 'settings', 'label' => 'Settings'])->save();
    BlockContentType::create(['id' => 'text_content', 'label' => 'Text'])->save();
    $this->addField('paragraph', 'settings', 'field_value', 'string');
    foreach (['field_anchor_menu_settings', 'field_tooltip'] as $name) {
      $this->addField('block_content', 'text_content', $name, 'entity_reference_revisions');
    }
  }

  /**
   * Creates a field on the test bundle.
   */
  private function addField(string $entityType, string $bundle, string $name, string $type): void {
    $storage = FieldStorageConfig::create([
      'entity_type' => $entityType,
      'field_name' => $name,
      'type' => $type,
      'settings' => $type === 'string' ? [] : ['target_type' => 'paragraph'],
    ]);
    $storage->save();
    FieldConfig::create([
      'field_storage' => $storage,
      'bundle' => $bundle,
      'label' => $name,
    ])->save();
  }

  /**
   * Checks both the reported empty tooltip and a populated tooltip.
   *
   * @dataProvider tooltipCases
   */
  public function testParagraphCopies(bool $tooltip): void {
    $source = BlockContent::create(['type' => 'text_content', 'info' => 'Example']);
    $source->setNonReusable();
    $fields = ['field_anchor_menu_settings' => 'Anchor'];
    if ($tooltip) {
      $fields['field_tooltip'] = 'Tooltip';
    }
    foreach ($fields as $name => $value) {
      $source->set($name, [[
        'entity' => Paragraph::create([
          'type' => 'settings',
          'field_value' => $value,
        ]),
      ],
      ]);
    }
    $source->save();
    $component = new SectionComponent($this->container->get('uuid')->generate(), 'content', [
      'id' => 'inline_block:text_content',
      'block_id' => $source->id(),
      'block_revision_id' => $source->getRevisionId(),
      'view_mode' => 'full',
    ]);
    $service = $this->container->get('layout_builder_clipboard.inline_block_duplicator');
    $snapshot = $service->snapshot($component);
    $ids = [$source->id()];
    for ($index = 0; $index < 2; $index++) {
      $plugin = $service->duplicate($snapshot, 'content')->getPlugin();
      $plugin->saveBlockContent();
      $ids[] = $plugin->getConfiguration()['block_id'];
    }
    $blocks = $this->container->get('entity_type.manager')->getStorage('block_content');
    $paragraphs = $this->container->get('entity_type.manager')->getStorage('paragraph');
    $blocks->resetCache();
    $paragraphs->resetCache();
    foreach ($fields as $name => $value) {
      $children = [];
      foreach ($ids as $id) {
        $block = $blocks->load($id);
        self::assertSame(!$tooltip, $block->get('field_tooltip')->isEmpty());
        $child = $block->get($name)->entity;
        self::assertInstanceOf(Paragraph::class, $child);
        self::assertSame($value, $child->get('field_value')->value);
        self::assertSame((string) $id, (string) $child->get('parent_id')->value);
        $children[] = $child->id();
      }
      self::assertCount(3, array_unique($children));
      $edited = $paragraphs->load($children[1]);
      $edited->set('field_value', 'Edited');
      $edited->save();
      $paragraphs->resetCache();
      self::assertSame($value, $paragraphs->load($children[0])->get('field_value')->value);
      self::assertSame('Edited', $paragraphs->load($children[1])->get('field_value')->value);
      self::assertSame($value, $paragraphs->load($children[2])->get('field_value')->value);
    }
  }

  /**
   * Copies an unsaved Webspark-style block twice without saving the source.
   */
  public function testDraftParagraphCopies(): void {
    $source = BlockContent::create(['type' => 'text_content', 'info' => 'Draft']);
    $source->setNonReusable();
    $child = Paragraph::create(['type' => 'settings', 'field_value' => 'Anchor']);
    $source->set('field_anchor_menu_settings', [['entity' => $child]]);
    $component = new SectionComponent($this->container->get('uuid')->generate(), 'content', [
      'id' => 'inline_block:text_content',
      'block_serialized' => serialize($source),
    ]);
    $service = $this->container->get('layout_builder_clipboard.inline_block_duplicator');
    $snapshot = $service->snapshot($component);
    $copies = [
      $service->duplicate($snapshot, 'content'),
      $service->duplicate($snapshot, 'content'),
    ];
    $blocks = $this->container->get('entity_type.manager')->getStorage('block_content');
    $paragraphs = $this->container->get('entity_type.manager')->getStorage('paragraph');
    self::assertEmpty($blocks->loadMultiple());
    self::assertEmpty($paragraphs->loadMultiple());
    $ids = [];
    foreach ($copies as $copy) {
      $plugin = $copy->getPlugin();
      $plugin->saveBlockContent();
      $id = $plugin->getConfiguration()['block_id'];
      $blocks->resetCache();
      $paragraphs->resetCache();
      $anchor = $blocks->load($id)->get('field_anchor_menu_settings')->entity;
      self::assertSame('Anchor', $anchor->get('field_value')->value);
      self::assertSame((string) $id, (string) $anchor->get('parent_id')->value);
      $ids[] = $anchor->id();
    }
    self::assertCount(2, array_unique($ids));
    self::assertCount(2, $blocks->loadMultiple());
    self::assertTrue($source->isNew());
  }

  /**
   * Provides text block variants.
   */
  public static function tooltipCases(): array {
    return [
      'empty tooltip' => [FALSE],
      'populated tooltip' => [TRUE],
    ];
  }

}
