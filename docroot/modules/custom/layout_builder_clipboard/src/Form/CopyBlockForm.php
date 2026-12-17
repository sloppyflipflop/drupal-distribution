<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard\Form;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\TempStore\TempStoreException;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder_clipboard\ClipboardFeedback;
use Drupal\layout_builder_clipboard\ClipboardStorage;
use Drupal\layout_builder_clipboard\InlineBlockDuplicator;
use Drupal\layout_builder_clipboard\Render\ClipboardMenu;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Copies an inline block without changing the layout being edited.
 */
final class CopyBlockForm extends FormBase {

  /**
   * Constructs the copy form.
   */
  public function __construct(
    protected ClipboardStorage $clipboard,
    protected InlineBlockDuplicator $duplicator,
    protected LayoutTempstoreRepositoryInterface $layouts,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('layout_builder_clipboard.storage'),
      $container->get('layout_builder_clipboard.inline_block_duplicator'),
      $container->get('layout_builder.tempstore_repository'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'layout_builder_clipboard_copy_block';
  }

  /**
   * Resolves an inline component in its actual source region.
   */
  private function source(SectionStorageInterface $storage, $delta, $region, $uuid): ?SectionComponent {
    // Named-route checks skip the layout tempstore route enhancer. Resolve
    // the same draft for contextual links, copy requests and paste checks.
    $section = $this->layouts->get($storage)->getSections()[$delta] ?? NULL;
    $component = $section ? ($section->getComponents()[$uuid] ?? NULL) : NULL;
    if (!$component || $component->getRegion() !== $region) {
      return NULL;
    }
    return ClipboardMenu::isInlineBlockSource($component) ? $component : NULL;
  }

  /**
   * Complements core layout and inline block route access checks.
   */
  public function access(SectionStorageInterface $section_storage, $delta, $region, $uuid, AccountInterface $account): AccessResultInterface {
    if (!$account->isAuthenticated() || $section_storage->getStorageType() !== 'overrides'
      || !$this->source($section_storage, $delta, $region, $uuid)) {
      return AccessResult::forbidden()->setCacheMaxAge(0);
    }
    $entity = $section_storage->getContextValue('entity');
    if (!$entity instanceof EntityInterface || $entity->isNew()) {
      return AccessResult::forbidden()->setCacheMaxAge(0);
    }
    return $entity->access('update', $account, TRUE)->setCacheMaxAge(0);
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?SectionStorageInterface $section_storage = NULL, $delta = NULL, $region = NULL, $uuid = NULL) {
    if (!$section_storage || !$this->access($section_storage, $delta, $region, $uuid, $this->currentUser())->isAllowed()) {
      throw new AccessDeniedHttpException();
    }
    $component = $this->source($section_storage, $delta, $region, $uuid);
    $config = $component->toArray()['configuration'];
    $form['#cache']['max-age'] = 0;
    $form['description'] = [
      '#markup' => $this->t('Copy @block to your private clipboard? This replaces your previous item.', [
        '@block' => ($config['label'] ?? '') ?: $this->t('this block'),
      ]),
    ];
    $form['actions']['#type'] = 'actions';
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Copy block'),
      '#button_type' => 'primary',
    ];
    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => $section_storage->getLayoutBuilderUrl(),
      '#attributes' => ['class' => ['dialog-cancel']],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // Resolve the current route again instead of trusting submitted block data.
    $route = $this->getRouteMatch();
    $storage = $route->getParameter('section_storage');
    $delta = $route->getParameter('delta');
    $region = $route->getParameter('region');
    $uuid = $route->getParameter('uuid');
    if (!$storage instanceof SectionStorageInterface
      || !$this->access($storage, $delta, $region, $uuid, $this->currentUser())->isAllowed()) {
      throw new AccessDeniedHttpException();
    }

    [$message, $type] = $this->copy($storage, $delta, $region, $uuid);
    $this->messenger()->addMessage($message, $type);
    $form_state->setRedirectUrl($storage->getLayoutBuilderUrl());
  }

  /**
   * Handles the CSRF-protected contextual menu POST.
   */
  public function quickCopy(SectionStorageInterface $section_storage, $delta, $region, $uuid): AjaxResponse {
    [$message, $type] = $this->copy($section_storage, $delta, $region, $uuid);
    $response = new AjaxResponse();
    $response->addCommand(new ClipboardFeedback((string) $message, $type === 'status'));
    return $response;
  }

  /**
   * Shares the copy operation between AJAX and the standard form fallback.
   */
  private function copy(SectionStorageInterface $storage, $delta, $region, $uuid): array {
    if (!$this->access($storage, $delta, $region, $uuid, $this->currentUser())->isAllowed()) {
      throw new AccessDeniedHttpException();
    }
    $type = 'status';
    try {
      $component = $this->source($storage, $delta, $region, $uuid);
      $snapshot = $this->duplicator->snapshot($component);
      $snapshot['source'] = [
        'type' => $storage->getStorageType(),
        'id' => $storage->getStorageId(),
        'delta' => (int) $delta,
      ];
      $this->clipboard->put('block', $snapshot);
      $message = $this->t('Block copied to your clipboard.');
    }
    catch (\DomainException $exception) {
      $type = 'error';
      $message = $this->t('This block contains unsupported content or a missing revision. Your clipboard is unchanged.');
    }
    catch (TempStoreException $exception) {
      $type = 'error';
      $message = $this->t('The clipboard is busy. Try again.');
    }

    return [$message, $type];
  }

}
