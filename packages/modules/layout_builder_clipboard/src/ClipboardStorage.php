<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard;

use Drupal\Core\TempStore\PrivateTempStore;
use Drupal\Core\TempStore\PrivateTempStoreFactory;

/**
 * Stores one temporary Layout Builder snapshot per editor.
 */
final class ClipboardStorage {

  private const KEY = 'item';

  /**
   * The private storage collection for this module.
   */
  private readonly PrivateTempStore $store;

  /**
   * Creates the clipboard using Drupal's owner-aware storage.
   */
  public function __construct(PrivateTempStoreFactory $factory) {
    $this->store = $factory->get('layout_builder_clipboard');
  }

  /**
   * Replaces the current item with one block or section snapshot.
   *
   * @throws \InvalidArgumentException
   *   When the kind is unsupported or the snapshot is empty.
   * @throws \Drupal\Core\TempStore\TempStoreException
   *   When the underlying write lock is unavailable.
   */
  public function put(string $kind, array $snapshot): void {
    if (!in_array($kind, ['block', 'section'], TRUE) || !$snapshot) {
      throw new \InvalidArgumentException('Expected a nonempty block or section snapshot.');
    }

    $this->store->set(self::KEY, [
      'kind' => $kind,
      'snapshot' => $snapshot,
    ]);
  }

  /**
   * Returns the current item without consuming it, or NULL after expiry.
   *
   * @return array{kind: string, snapshot: array}|null
   *   The editor's last copied item, if available.
   */
  public function get(): ?array {
    return $this->store->get(self::KEY);
  }

  /**
   * Clears this editor's clipboard, succeeding if already empty.
   *
   * @throws \Drupal\Core\TempStore\TempStoreException
   *   When the underlying delete lock is unavailable.
   */
  public function clear(): bool {
    return $this->store->delete(self::KEY);
  }

}
