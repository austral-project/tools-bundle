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

namespace Austral\ToolsBundle\Tests\Fixtures;

use Psr\Clock\ClockInterface;

/**
 * A clock that does not move by itself: the dates of the tests are known.
 */
final class FrozenClock implements ClockInterface
{
  /**
   * @var \DateTimeImmutable
   */
  private \DateTimeImmutable $now;

  /**
   * FrozenClock constructor
   *
   * @param string $now
   */
  public function __construct(string $now = '2026-01-01 12:00:00')
  {
    $this->now = new \DateTimeImmutable($now);
  }

  /**
   * now
   *
   * @return \DateTimeImmutable
   */
  public function now(): \DateTimeImmutable
  {
    return $this->now;
  }

  /**
   * sleep
   * The clock moves only when the test says so.
   *
   * @param float $seconds
   *
   * @return void
   */
  public function sleep(float $seconds): void
  {
    $this->now = $this->now->modify(\sprintf('%+d microseconds', (int) round($seconds * 1_000_000)));
  }
}
