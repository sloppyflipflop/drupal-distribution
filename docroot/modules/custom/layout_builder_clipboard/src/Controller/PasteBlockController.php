<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard\Controller;

use Drupal\Core\Access\AccessManagerInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\TempStore\TempStoreException;
use Drupal\layout_builder\Context\LayoutBuilderContextTrait;
use Drupal\layout_builder\Controller\LayoutRebuildTrait;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder_clipboard\ClipboardFeedback;
use Drupal\layout_builder_clipboard\ClipboardStorage;
use Drupal\layout_builder_clipboard\InlineBlockDuplicator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Stages independent inline block copies in the destination layout.
 */
final class PasteBlockController extends ControllerBase {

  use LayoutBuilderContextTrait;
  use LayoutRebuildTrait;

  /**
   * Constructs the paste action.
   */
  public function __construct(
    protected ClipboardStorage $clipboard,
    protected InlineBlockDuplicator $duplicator,
    protected BlockManagerInterface $blocks,
    protected LayoutTempstoreRepositoryInterface $layouts,
    protected AccessManagerInterface $routeAccess,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('layout_builder_clipboard.storage'),
      $container->get('layout_builder_clipboard.inline_block_duplicator'),
      $container->get('plugin.manager.block'),
      $container->get('layout_builder.tempstore_repository'),
      $container->get('access_manager'),
    );
  }

  /**
   * Checks current access to the original component before each paste.
   */
  private function canReadSource(array $snapshot): bool {
    $source = $snapshot['source'] ?? [];
    if (!isset($source['id'], $source['delta'], $snapshot['region'], $snapshot['uuid'])
      || ($source['type'] ?? NULL) !== 'overrides') {
      return FALSE;
    }
    return $this->routeAccess->checkNamedRoute('layout_builder_clipboard.copy_block', [
      'section_storage_type' => $source['type'],
      'section_storage' => $source['id'],
      'delta' => $source['delta'],
      'region' => $snapshot['region'],
      'uuid' => $snapshot['uuid'],
    ], $this->currentUser());
  }

  /**
   * Appends to the chosen region and lets Layout Builder own persistence.
   */
  public function paste(SectionStorageInterface $section_storage, int $delta, string $region): AjaxResponse {
    $item = $this->clipboard->get();
    if (($item['kind'] ?? NULL) !== 'block') {
      return $this->failure((string) $this->t('Copy a block before pasting.'));
    }
    $snapshot = $item['snapshot'];
    $page = $section_storage->getContextValue('entity');
    $section = $section_storage->getSections()[$delta] ?? NULL;
    if (!$page instanceof EntityInterface || !$page->access('update', $this->currentUser(), TRUE)->isAllowed()
      || !$section || !isset($section->getLayout()->getPluginDefinition()->getRegions()[$region])
      || !$this->canReadSource($snapshot)) {
      return $this->failure((string) $this->t('The source or destination is unavailable. Copy the block again.'));
    }

    // Use the same filtered list as the core inline block chooser.
    $definitions = $this->blocks->getFilteredDefinitions('layout_builder', $this->getPopulatedContexts($section_storage), [
      'section_storage' => $section_storage,
      'region' => $region,
      'list' => 'inline_blocks',
      'delta' => $delta,
    ]);
    if (!isset($definitions[$snapshot['configuration']['id']])) {
      return $this->failure((string) $this->t('This block type is not allowed in the selected region.'));
    }

    try {
      $copy = $this->duplicator->duplicate($snapshot, $region);
      $section->appendComponent($copy);
      $this->layouts->set($section_storage);
    }
    catch (\DomainException $exception) {
      return $this->failure((string) $this->t('This block cannot be pasted. Copy a supported block again.'));
    }
    catch (TempStoreException $exception) {
      return $this->failure((string) $this->t('Could not update the layout preview. Reload and try again.'));
    }

    $response = $this->rebuildLayout($section_storage);
    $response->addCommand(new ClipboardFeedback((string) $this->t('Block pasted. Save layout to keep it.')));
    return $response;
  }

  /**
   * Keeps the current layout intact on failure.
   */
  private function failure(string $message): AjaxResponse {
    $response = new AjaxResponse();
    $response->addCommand(new ClipboardFeedback($message));
    return $response;
  }

}
