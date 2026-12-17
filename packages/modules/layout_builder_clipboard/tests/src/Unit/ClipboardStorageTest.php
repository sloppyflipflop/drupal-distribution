<?php

declare(strict_types=1);

namespace Drupal\Tests\layout_builder_clipboard\Unit;

use Drupal\Core\KeyValueStore\KeyValueStoreExpirableInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\TempStore\PrivateTempStore;
use Drupal\Core\TempStore\PrivateTempStoreFactory;
use Drupal\layout_builder_clipboard\ClipboardStorage;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tests the service with Drupal's real private store and in-memory data.
 *
 * @group layout_builder_clipboard
 */
final class ClipboardStorageTest extends TestCase {

  /**
   * Simulated active editor.
   */
  private int $uid = 10;

  /**
   * Clipboard under test.
   */
  private ClipboardStorage $clipboard;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $data = [];
    $backend = $this->createMock(KeyValueStoreExpirableInterface::class);
    $backend->method('get')->willReturnCallback(static function ($key) use (&$data) {
      return $data[$key] ?? NULL;
    });
    $backend->method('setWithExpire')->willReturnCallback(static function ($key, $value, $ttl) use (&$data): void {
      self::assertGreaterThan(0, $ttl);
      $data[$key] = $value;
    });
    $backend->method('delete')->willReturnCallback(static function ($key) use (&$data): void {
      unset($data[$key]);
    });
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->method('acquire')->willReturn(TRUE);
    $account = $this->createMock(AccountProxyInterface::class);
    $account->method('id')->willReturnCallback(fn() => $this->uid);
    $account->method('isAnonymous')->willReturn(FALSE);
    $requests = new RequestStack();
    $requests->push(Request::create('/'));
    $store = new PrivateTempStore($backend, $lock, $account, $requests);
    $factory = $this->createMock(PrivateTempStoreFactory::class);
    $factory->expects(self::once())->method('get')
      ->with('layout_builder_clipboard')
      ->willReturn($store);
    $this->clipboard = new ClipboardStorage($factory);
  }

  /**
   * Checks repeated reads, replacement and idempotent clearing.
   */
  public function testLifecycle(): void {
    self::assertNull($this->clipboard->get());
    $this->clipboard->put('block', ['uuid' => 'first']);
    $item = ['kind' => 'block', 'snapshot' => ['uuid' => 'first']];
    self::assertSame($item, $this->clipboard->get());
    self::assertSame($item, $this->clipboard->get());
    $this->clipboard->put('section', ['layout_id' => 'layout_onecol']);
    self::assertSame([
      'kind' => 'section',
      'snapshot' => ['layout_id' => 'layout_onecol'],
    ], $this->clipboard->get());
    self::assertTrue($this->clipboard->clear());
    self::assertNull($this->clipboard->get());
    self::assertTrue($this->clipboard->clear());
  }

  /**
   * Switching editors must isolate reads, writes and deletions.
   */
  public function testEditorIsolation(): void {
    $this->clipboard->put('block', ['uuid' => 'first']);
    $this->uid = 20;
    self::assertNull($this->clipboard->get());
    $this->clipboard->put('block', ['uuid' => 'second']);
    self::assertSame('second', $this->clipboard->get()['snapshot']['uuid']);
    $this->clipboard->clear();
    $this->uid = 10;
    self::assertSame('first', $this->clipboard->get()['snapshot']['uuid']);
  }

  /**
   * An invalid copy must preserve the last valid snapshot.
   */
  public function testInvalidInput(): void {
    $this->clipboard->put('block', ['uuid' => 'valid']);
    foreach ([['page', ['id' => 1]], ['section', []]] as [$kind, $snapshot]) {
      try {
        $this->clipboard->put($kind, $snapshot);
        self::fail('Invalid clipboard input was accepted.');
      }
      catch (\InvalidArgumentException $exception) {
        self::assertSame('valid', $this->clipboard->get()['snapshot']['uuid']);
      }
    }
  }

}
