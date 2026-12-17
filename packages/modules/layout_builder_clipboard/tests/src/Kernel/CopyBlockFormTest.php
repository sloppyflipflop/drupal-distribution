<?php

declare(strict_types=1);

namespace Drupal\Tests\layout_builder_clipboard\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Session\UserSession;
use Drupal\Core\Url;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder_clipboard\Controller\PasteBlockController;
use Drupal\layout_builder_clipboard\Form\CopyBlockForm;
use Drupal\layout_builder_clipboard\Render\ClipboardMenu;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;

/**
 * Exercises the copy action with a real saved block and a test layout.
 *
 * @group layout_builder_clipboard
 */
final class CopyBlockFormTest extends KernelTestBase {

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
   * Saving the same UUID must change its menu ID without replacing core data.
   */
  public function testClipboardMenuMetadata(): void {
    $uuid = $this->container->get('uuid')->generate();
    $storage = $this->createMock(SectionStorageInterface::class);
    $storage->method('getStorageType')->willReturn('overrides');
    $section = new Section('layout_onecol');
    $storage->method('getSections')->willReturn([$section]);
    $element = ['#section_storage' => $storage];
    $layout = &$element['layout_builder'][1]['layout-builder__section'];
    $layout['#attributes']['data-layout-delta'] = 0;
    $layout['content'][$uuid]['#contextual_links']['layout_builder_block'] = [
      'metadata' => ['operations' => 'move:update:remove'],
    ];
    unset($layout);
    foreach (['unavailable' => NULL, 'quick' => 10, 'draft' => NULL] as $state => $revision) {
      $section->appendComponent(new SectionComponent($uuid, 'content', [
        'id' => 'inline_block:sample',
        'block_revision_id' => $revision,
        'block_serialized' => $state === 'draft' ? 'pending' : NULL,
      ]));
      $result = ClipboardMenu::preRender($element);
      $block = $result['layout_builder'][1]['layout-builder__section']['content'][$uuid];
      $metadata = $block['#contextual_links']['layout_builder_block']['metadata'];
      self::assertSame($state, $metadata['clipboard']);
      if ($state === 'unavailable') {
        self::assertArrayNotHasKey('clipboard_version', $metadata);
      }
      else {
        self::assertArrayHasKey('clipboard_version', $metadata);
        $again = ClipboardMenu::preRender($element);
        $repeated = $again['layout_builder'][1]['layout-builder__section']['content'][$uuid];
        self::assertSame($metadata, $repeated['#contextual_links']['layout_builder_block']['metadata']);
      }
      self::assertSame('move:update:remove', $metadata['operations']);
      $section->removeComponent($uuid);
    }
  }

  /**
   * Newly installed inline block types need no clipboard registration.
   */
  public function testNewInlineBlockType(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('block_content');
    $this->installSchema('layout_builder', ['inline_block_usage']);
    $service = $this->container->get('layout_builder_clipboard.inline_block_duplicator');
    $bundle = 'future_' . strtolower($this->randomMachineName());
    BlockContentType::create(['id' => $bundle, 'label' => 'Future block'])->save();
    $source = BlockContent::create(['type' => $bundle, 'info' => 'New component']);
    $source->setNonReusable();
    $uuid = $this->container->get('uuid')->generate();
    $config = [
      'id' => 'inline_block:' . $bundle,
      'block_serialized' => serialize($source),
    ];
    $draft = new SectionComponent($uuid, 'content', $config);
    self::assertTrue(ClipboardMenu::isInlineBlockSource($draft));
    $copy = $service->duplicate($service->snapshot($draft), 'content');
    self::assertNotSame($uuid, $copy->getUuid());
    self::assertTrue(ClipboardMenu::isInlineBlockSource($copy));
    self::assertSame($config['id'], $copy->toArray()['configuration']['id']);
    self::assertTrue($source->isNew());

    $source->save();
    $config['block_serialized'] = NULL;
    $config['block_id'] = $source->id();
    $config['block_revision_id'] = $source->getRevisionId();
    $saved = new SectionComponent($uuid, 'content', $config);
    self::assertTrue(ClipboardMenu::isInlineBlockSource($saved));
    $snapshot = $service->snapshot($saved);
    self::assertSame($config['id'], $snapshot['configuration']['id']);

    // A revision ID alone must never enable copy on other plugin families.
    foreach (['field_block:node:page:title', 'block_content:' . $source->uuid()] as $id) {
      $config['id'] = $id;
      $other = new SectionComponent($uuid, 'content', $config);
      self::assertFalse(ClipboardMenu::isInlineBlockSource($other));
    }
  }

  /**
   * Opening a form must not copy. A valid submission stores one snapshot.
   */
  public function testCopyAction(): void {
    $this->installEntitySchema('user');
    $this->installEntitySchema('block_content');
    $this->installSchema('layout_builder', ['inline_block_usage']);
    BlockContentType::create(['id' => 'sample', 'label' => 'Sample'])->save();
    $account = $this->container->get('current_user');
    $account->setAccount(new UserSession(['uid' => 101]));
    $source = BlockContent::create(['type' => 'sample', 'info' => 'Example']);
    $source->setNonReusable();
    $source->save();
    $uuid = $this->container->get('uuid')->generate();
    $component = new SectionComponent($uuid, 'content', [
      'id' => 'inline_block:sample',
      'block_id' => $source->id(),
      'block_revision_id' => $source->getRevisionId(),
    ]);
    $section = new Section('layout_onecol', [], [$component]);
    $pending = $this->container->get('uuid')->generate();
    $section->appendComponent(new SectionComponent($pending, 'content', [
      'id' => 'inline_block:sample',
      'block_serialized' => serialize(BlockContent::create([
        'type' => 'sample',
        'info' => 'Draft',
        'reusable' => FALSE,
      ])),
    ]));
    $page = $this->createMock(EntityInterface::class);
    $page->method('isNew')->willReturn(FALSE);
    $page->method('access')->with('update', $account, TRUE)->willReturn(AccessResult::allowed());
    $storage = $this->createMock(SectionStorageInterface::class);
    $storage->method('getStorageType')->willReturn('overrides');
    $storage->method('getStorageId')->willReturn('node.1');
    $storage->method('getSections')->willReturn([$section]);
    $storage->method('getContextValue')->with('entity')->willReturn($page);
    $storage->method('getLayoutBuilderUrl')->willReturn(Url::fromUri('internal:/node/1/layout'));

    // Named-route access can receive the saved layout before route enhancement.
    $saved = $this->createMock(SectionStorageInterface::class);
    $saved->method('getStorageType')->willReturn('overrides');
    $saved->method('getStorageId')->willReturn('node.1');
    $saved->method('getContextValue')->with('entity')->willReturn($page);
    $saved->method('getSections')->willReturn([new Section('layout_onecol')]);
    $layouts = $this->createMock(LayoutTempstoreRepositoryInterface::class);
    $layouts->method('get')->willReturn($storage);
    $this->container->set('layout_builder.tempstore_repository', $layouts);
    $action = CopyBlockForm::create($this->container);
    self::assertTrue($action->access($saved, 0, 'content', $pending, $account)->isAllowed());
    self::assertFalse($action->access($saved, 0, 'other', $pending, $account)->isAllowed());
    self::assertTrue($action->access($storage, 0, 'content', $uuid, $account)->isAllowed());
    self::assertFalse($action->access($storage, 0, 'other', $uuid, $account)->isAllowed());
    self::assertTrue($action->access($storage, 0, 'content', $pending, $account)->isAllowed());
    self::assertFalse($action->access($storage, 1, 'content', $uuid, $account)->isAllowed());

    $state = new FormState();
    $clipboard = $this->container->get('layout_builder_clipboard.storage');
    $form = $action->buildForm([], $state, $storage, 0, 'content', $uuid);
    self::assertNull($clipboard->get());
    $paste = PasteBlockController::create($this->container);
    $empty = $paste->paste($storage, 0, 'content');
    self::assertSame('lbcFeedback', $empty->getCommands()[0]['command']);
    self::assertCount(2, $section->getComponents());
    $request = Request::create('/clipboard-test', 'POST');
    $request->headers->set('X-Requested-With', 'XMLHttpRequest');
    $request->attributes->add([
      '_route' => 'layout_builder_clipboard.copy_block',
      '_route_object' => new Route('/copy/{section_storage}/{delta}/{region}/{uuid}'),
      'section_storage' => $storage,
      'delta' => '0',
      'region' => 'content',
      'uuid' => $uuid,
    ]);
    $stack = $this->container->get('request_stack');
    $stack->push($request);
    try {
      $action->submitForm($form, $state);
      $item = $clipboard->get();
      self::assertSame('block', $item['kind']);
      self::assertSame($uuid, $item['snapshot']['uuid']);
      self::assertSame('node.1', $item['snapshot']['source']['id']);
      self::assertTrue($clipboard->clear());
      $response = $action->quickCopy($storage, 0, 'content', $uuid);
      $command = $response->getCommands()[0];
      self::assertSame('lbcFeedback', $command['command']);
      self::assertTrue($command['copied']);
      self::assertSame($uuid, $clipboard->get()['snapshot']['uuid']);
      $draft = $action->quickCopy($saved, 0, 'content', $pending);
      self::assertTrue($draft->getCommands()[0]['copied']);
      self::assertSame($pending, $clipboard->get()['snapshot']['uuid']);
      $invalid = $paste->paste($storage, 99, 'content');
      self::assertSame('lbcFeedback', $invalid->getCommands()[0]['command']);
      self::assertCount(2, $section->getComponents());
      self::assertSame($component, $section->getComponent($uuid));
    }
    finally {
      $stack->pop();
    }
  }

}
