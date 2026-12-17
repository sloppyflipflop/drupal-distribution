<?php

declare(strict_types=1);

namespace Drupal\Tests\layout_builder_clipboard\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\Core\Session\UserSession;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Plugin\Block\InlineBlock;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder_clipboard\InlineBlockDuplicator;

/**
 * Exercises real revision loading and block identity in a Drupal test database.
 *
 * @group layout_builder_clipboard
 */
final class InlineBlockDuplicatorTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'filter',
    'text',
    'block',
    'block_content',
    'layout_discovery',
    'contextual',
    'layout_builder',
    'layout_builder_clipboard',
  ];

  /**
   * The registered duplication service.
   */
  private InlineBlockDuplicator $duplicator;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('block_content');
    $this->installSchema('layout_builder', ['inline_block_usage']);
    BlockContentType::create(['id' => 'sample', 'label' => 'Sample'])->save();
    $this->duplicator = $this->container->get('layout_builder_clipboard.inline_block_duplicator');
  }

  /**
   * Confirms that two pastes use separate identities and a pinned revision.
   */
  public function testIndependentCopies(): void {
    $block = BlockContent::create(['type' => 'sample', 'info' => 'Original']);
    $block->setNonReusable();
    $block->save();
    $component = new SectionComponent($this->container->get('uuid')->generate(), 'first', [
      'id' => 'inline_block:sample',
      'block_id' => $block->id(),
      'block_revision_id' => $block->getRevisionId(),
      'view_mode' => 'full',
    ], ['example' => 'preserved']);
    $component->setWeight(4);
    $snapshot = $this->duplicator->snapshot($component);
    $block->setNewRevision(TRUE);
    $block->set('info', 'Later revision');
    $block->save();

    $ids = [$component->getUuid()];
    $entities = [$block->uuid()];
    foreach (['second', 'third'] as $region) {
      $copy = $this->duplicator->duplicate($snapshot, $region);
      $data = $copy->toArray();
      $config = $data['configuration'];
      $ids[] = $copy->getUuid();
      self::assertSame($region, $copy->getRegion());
      self::assertSame(4, $copy->getWeight());
      self::assertSame($snapshot['additional'], $data['additional']);
      self::assertSame('full', $config['view_mode']);
      self::assertNull($config['block_id']);
      self::assertNull($config['block_revision_id']);
      self::assertNotEmpty($config['block_serialized']);

      // Exercise core's save path with the snapshot built by this test.
      $plugin = $copy->getPlugin();
      self::assertInstanceOf(InlineBlock::class, $plugin);
      $plugin->saveBlockContent();
      $saved = $plugin->getConfiguration();
      self::assertNull($saved['block_serialized']);
      self::assertNotEmpty($saved['block_id']);
      self::assertNotEmpty($saved['block_revision_id']);
      self::assertNotEquals($block->id(), $saved['block_id']);
      $entity = BlockContent::load($saved['block_id']);
      self::assertInstanceOf(BlockContent::class, $entity);
      self::assertSame($saved['block_revision_id'], $entity->getRevisionId());
      self::assertFalse($entity->isReusable());
      self::assertSame('Original', $entity->label());
      $entities[] = $entity->uuid();
    }
    self::assertCount(3, array_unique($ids));
    self::assertCount(3, array_unique($entities));
    self::assertSame($snapshot, $component->toArray());
    self::assertSame('Later revision', BlockContent::load($block->id())->label());
  }

  /**
   * Copies once, pastes twice and edits one copy using the registered services.
   */
  public function testClipboardRoundTrip(): void {
    $account = $this->container->get('current_user');
    $account->setAccount(new UserSession(['uid' => 101]));
    $clipboard = $this->container->get('layout_builder_clipboard.storage');
    $source = BlockContent::create(['type' => 'sample', 'info' => 'Source']);
    $source->setNonReusable();
    $source->save();
    $component = new SectionComponent($this->container->get('uuid')->generate(), 'first', [
      'id' => 'inline_block:sample',
      'block_id' => $source->id(),
      'block_revision_id' => $source->getRevisionId(),
      'view_mode' => 'full',
    ]);
    $clipboard->put('block', $this->duplicator->snapshot($component));

    // A second editor cannot read the first editor's clipboard.
    $account->setAccount(new UserSession(['uid' => 102]));
    self::assertNull($clipboard->get());
    $account->setAccount(new UserSession(['uid' => 101]));

    $ids = [];
    foreach (['second', 'third'] as $region) {
      $item = $clipboard->get();
      self::assertSame('block', $item['kind']);
      $copy = $this->duplicator->duplicate($item['snapshot'], $region);
      $plugin = $copy->getPlugin();
      self::assertInstanceOf(InlineBlock::class, $plugin);
      $plugin->saveBlockContent();
      $ids[] = $plugin->getConfiguration()['block_id'];
    }
    self::assertCount(3, array_unique([$source->id(), $ids[0], $ids[1]]));
    $first = BlockContent::load($ids[0]);
    $first->set('info', 'Edited first copy');
    $first->save();
    self::assertTrue($clipboard->clear());
    self::assertNull($clipboard->get());

    // Reload persisted entities so cached objects cannot mask a shared edit.
    $storage = $this->container->get('entity_type.manager')->getStorage('block_content');
    $storage->resetCache();
    self::assertSame('Source', $storage->load($source->id())->label());
    self::assertSame('Edited first copy', $storage->load($ids[0])->label());
    self::assertSame('Source', $storage->load($ids[1])->label());
  }

  /**
   * Pending edits take precedence over the previous saved revision.
   */
  public function testDraftEdit(): void {
    $block = BlockContent::create(['type' => 'sample', 'info' => 'Saved']);
    $block->setNonReusable();
    $block->save();
    $block->set('info', 'Pending');
    $component = new SectionComponent($this->container->get('uuid')->generate(), 'first', [
      'id' => 'inline_block:sample',
      'block_id' => $block->id(),
      'block_revision_id' => $block->getRevisionId(),
      'block_serialized' => serialize($block),
    ]);
    $snapshot = $this->duplicator->snapshot($component);
    $block->set('info', 'Later');
    $plugin = $this->duplicator->duplicate($snapshot, 'second')->getPlugin();
    $plugin->saveBlockContent();
    $id = $plugin->getConfiguration()['block_id'];
    self::assertNotEquals($block->id(), $id);
    $storage = $this->container->get('entity_type.manager')->getStorage('block_content');
    $storage->resetCache();
    self::assertSame('Saved', $storage->load($block->id())->label());
    self::assertSame('Pending', $storage->load($id)->label());
  }

  /**
   * Rejects malformed, missing and non-inline sources.
   */
  public function testUnsupportedSources(): void {
    foreach ([
      ['id' => 'system_branding_block'],
      ['id' => 'inline_block:sample', 'block_serialized' => 'unsaved'],
      ['id' => 'inline_block:sample', 'block_revision_id' => 9999],
    ] as $config) {
      $component = new SectionComponent($this->container->get('uuid')->generate(), 'first', $config);
      try {
        $this->duplicator->snapshot($component);
        self::fail('An unsupported component was accepted.');
      }
      catch (\DomainException $exception) {
        self::assertNotEmpty($exception->getMessage());
      }
    }
  }

}
