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

namespace Austral\ToolsBundle\Bridge\Messenger;

use Austral\ToolsBundle\Services\ServicesStatusChecker;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;

/**
 * Austral Worker heartbeat listener.
 *
 * Heartbeat of the worker "messenger:consume" (ServicesStatusChecker::MESSENGER_WORKER) in the cache pool of
 * ServicesStatusChecker: a beat when the worker starts, then at most every INTERVAL seconds while it runs (the worker
 * dispatches WorkerRunningEvent after each message and each idle loop); the heartbeat is removed when it stops.
 * Loaded only when symfony/messenger is installed (AustralToolsExtension). The time of the last beat is kept in the
 * memory of the worker process.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class WorkerHeartbeatListener
{
  /**
   * Minimum number of seconds between two beats while the worker runs.
   */
  public const int INTERVAL = 5;

  /**
   * Unix time of the last beat of this process, null before the first one and after a stop.
   *
   * @var float|null
   */
  private ?float $lastBeat = null;

  /**
   * WorkerHeartbeatListener constructor
   *
   * @param ServicesStatusChecker $statusChecker
   * @param ClockInterface|null   $clock         current time, the system time when null
   */
  public function __construct(
    private readonly ServicesStatusChecker $statusChecker,
    private readonly ?ClockInterface $clock = null,
  ) {
  }

  /**
   * onWorkerStarted
   * The worker starts: beat at once.
   *
   * @param WorkerStartedEvent $event
   *
   * @return void
   */
  public function onWorkerStarted(WorkerStartedEvent $event): void
  {
    $this->beat();
  }

  /**
   * onWorkerRunning
   * The worker handled a message or waited for one: beat when the last beat is INTERVAL seconds old or more.
   *
   * @param WorkerRunningEvent $event
   *
   * @return void
   */
  public function onWorkerRunning(WorkerRunningEvent $event): void
  {
    if (null !== $this->lastBeat && $this->now() - $this->lastBeat < self::INTERVAL)
    {
      return;
    }
    $this->beat();
  }

  /**
   * onWorkerStopped
   * The worker stops: its heartbeat is removed.
   *
   * @param WorkerStoppedEvent $event
   *
   * @return void
   */
  public function onWorkerStopped(WorkerStoppedEvent $event): void
  {
    $this->lastBeat = null;
    $this->statusChecker->stop(ServicesStatusChecker::MESSENGER_WORKER);
  }

  /**
   * beat
   *
   * @return void
   */
  private function beat(): void
  {
    $this->lastBeat = $this->now();
    $this->statusChecker->beat(ServicesStatusChecker::MESSENGER_WORKER);
  }

  /**
   * now
   *
   * @return float current Unix time, with microseconds
   */
  private function now(): float
  {
    return (float) ($this->clock?->now() ?? new \DateTimeImmutable())->format('U.u');
  }
}
