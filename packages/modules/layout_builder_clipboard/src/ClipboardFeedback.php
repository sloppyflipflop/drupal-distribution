<?php

declare(strict_types=1);

namespace Drupal\layout_builder_clipboard;

use Drupal\Core\Ajax\CommandInterface;

/**
 * Sends a plain-text result to the editor without opening a dialog.
 */
final class ClipboardFeedback implements CommandInterface {

  /**
   * Constructs a clipboard notification.
   */
  public function __construct(
    private readonly string $message,
    private readonly bool $copied = FALSE,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    return [
      'command' => 'lbcFeedback',
      'message' => $this->message,
      'copied' => $this->copied,
    ];
  }

}
