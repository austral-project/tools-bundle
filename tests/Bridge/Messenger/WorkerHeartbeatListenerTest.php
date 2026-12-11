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
use Austral\ToolsBundle\Tests\Fixtures\FrozenClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Worker;

/**
 * Heartbeat of the worker messenger:consume: a beat at start, at most every 5 seconds while it runs, removed at stop.
 */
#[CoversClass(WorkerHeartbeatListener::class)]
final class WorkerHeartbeatListenerTest extends TestCase
{
  /**
   * @var FrozenClock
   */
  private FrozenClock $clock;

  /**
   * @var Worker
   */
  private Worker $worker;

  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    $this->clock = new FrozenClock();
    $this->worker = new Worker([], new MessageBus());
  }

  /**
   * testBeatWhenTheWorkerStarts
   *
   * @return void
   */
  public function testBeatWhenTheWorkerStarts(): void
  {
    $checker = $this->createMock(ServicesStatusChecker::class);
    $checker->expects(self::once())->method('beat')->with(ServicesStatusChecker::MESSENGER_WORKER);
    $checker->expects(self::never())->method('stop');

    new WorkerHeartbeatListener($checker, $this->clock)->onWorkerStarted(new WorkerStartedEvent($this->worker));
  }

  /**
   * testBeatAtMostEveryInterval
   *
   * @return void
   */
  public function testBeatAtMostEveryInterval(): void
  {
    $checker = $this->createMock(ServicesStatusChecker::class);
    $checker->expects(self::exactly(3))->method('beat')->with(ServicesStatusChecker::MESSENGER_WORKER);
    $listener = new WorkerHeartbeatListener($checker, $this->clock);

    // First event of the process: beat
    $listener->onWorkerRunning($this->running());
    // Less than 5 seconds after the last beat: no beat
    $this->clock->sleep(1);
    $listener->onWorkerRunning($this->running());
    $this->clock->sleep(3.9);
    $listener->onWorkerRunning($this->running(idle: false));
    // 5 seconds after the last beat: beat
    $this->clock->sleep(0.1);
    $listener->onWorkerRunning($this->running());
    $this->clock->sleep(4);
    $listener->onWorkerRunning($this->running());
    // A long message: beat at the next event
    $this->clock->sleep(60);
    $listener->onWorkerRunning($this->running(idle: false));
  }

  /**
   * testNoBeatJustAfterTheStart
   *
   * @return void
   */
  public function testNoBeatJustAfterTheStart(): void
  {
    $checker = $this->createMock(ServicesStatusChecker::class);
    $checker->expects(self::once())->method('beat');
    $listener = new WorkerHeartbeatListener($checker, $this->clock);

    $listener->onWorkerStarted(new WorkerStartedEvent($this->worker));
    $this->clock->sleep(1);
    $listener->onWorkerRunning($this->running());
  }

  /**
   * testStopRemovesTheHeartbeat
   *
   * @return void
   */
  public function testStopRemovesTheHeartbeat(): void
  {
    $checker = $this->createMock(ServicesStatusChecker::class);
    $checker->expects(self::once())->method('stop')->with(ServicesStatusChecker::MESSENGER_WORKER);
    $checker->expects(self::exactly(2))->method('beat');
    $listener = new WorkerHeartbeatListener($checker, $this->clock);

    $listener->onWorkerStarted(new WorkerStartedEvent($this->worker));
    $listener->onWorkerStopped(new WorkerStoppedEvent($this->worker));
    // A worker started again in the same process beats at once
    $listener->onWorkerRunning($this->running());
  }

  /**
   * testWithTheStatusChecker
   * The worker and the application share the pool.
   *
   * @return void
   */
  public function testWithTheStatusChecker(): void
  {
    $cache = new ArrayAdapter();
    $listener = new WorkerHeartbeatListener(new ServicesStatusChecker($cache, 30, $this->clock), $this->clock);
    $application = new ServicesStatusChecker($cache, 30, $this->clock);

    self::assertFalse($application->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));

    $listener->onWorkerStarted(new WorkerStartedEvent($this->worker));
    self::assertTrue($application->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));

    // The worker runs for a minute: the heartbeat stays fresh
    for ($second = 0; $second < 60; ++$second)
    {
      $this->clock->sleep(1);
      $listener->onWorkerRunning($this->running());
      self::assertTrue($application->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
    }

    $listener->onWorkerStopped(new WorkerStoppedEvent($this->worker));
    self::assertFalse($application->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testAWorkerKilledExpires
   * Without WorkerStoppedEvent (kill -9, container removed), the heartbeat expires after the ttl.
   *
   * @return void
   */
  public function testAWorkerKilledExpires(): void
  {
    $cache = new ArrayAdapter();
    $listener = new WorkerHeartbeatListener(new ServicesStatusChecker($cache, 30, $this->clock), $this->clock);
    $application = new ServicesStatusChecker($cache, 30, $this->clock);

    $listener->onWorkerStarted(new WorkerStartedEvent($this->worker));
    $this->clock->sleep(30);

    self::assertFalse($application->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * running
   *
   * @param bool $idle
   *
   * @return WorkerRunningEvent
   */
  private function running(bool $idle = true): WorkerRunningEvent
  {
    return new WorkerRunningEvent($this->worker, $idle);
  }
}
