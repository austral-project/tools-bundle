<?php

/*
 * This file is part of the Austral Tools Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\ToolsBundle\Tests\Bridge\Messenger;

use Austral\ToolsBundle\Bridge\Messenger\WorkerHeartbeatListener;
use Austral\ToolsBundle\Services\ServicesStatusChecker;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Worker;

/**
 * In an application (FrameworkBundle, cache.app): the events of the worker reach the listener through the event
 * dispatcher, and the public alias austral.tools.status-checker sees the heartbeat.
 */
#[CoversClass(WorkerHeartbeatListener::class)]
final class WorkerHeartbeatKernelTest extends KernelTestCase
{
  /**
   * setUp
   * The kernel without debug: the default logger of the framework writes no debug line in the output of PHPUnit.
   *
   * @return void
   */
  protected function setUp(): void
  {
    self::bootKernel(['debug' => false]);
  }

  /**
   * tearDown
   *
   * @return void
   */
  protected function tearDown(): void
  {
    // cache.app is kept between the runs: no heartbeat left behind
    $this->statusChecker()->stop(ServicesStatusChecker::MESSENGER_WORKER);
    parent::tearDown();
  }

  /**
   * testTheWorkerEventsUpdateTheStatus
   *
   * @return void
   */
  public function testTheWorkerEventsUpdateTheStatus(): void
  {
    $statusChecker = $this->statusChecker();
    $dispatcher = self::getContainer()->get('event_dispatcher');
    self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
    $worker = new Worker([], new MessageBus());
    $statusChecker->stop(ServicesStatusChecker::MESSENGER_WORKER);

    $dispatcher->dispatch(new WorkerStartedEvent($worker));
    self::assertTrue($statusChecker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));

    $dispatcher->dispatch(new WorkerStoppedEvent($worker));
    self::assertFalse($statusChecker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * statusChecker
   *
   * @return ServicesStatusChecker
   */
  private function statusChecker(): ServicesStatusChecker
  {
    $statusChecker = self::getContainer()->get('austral.tools.status-checker');
    self::assertInstanceOf(ServicesStatusChecker::class, $statusChecker);

    return $statusChecker;
  }
}
