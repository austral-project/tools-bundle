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

namespace Austral\ToolsBundle\Services;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Austral Services status checker.
 *
 * A long-running command (the worker "messenger:consume", see Bridge\Messenger\WorkerHeartbeatListener) records a
 * heartbeat in a cache pool (PSR-6, austral_tools.status.cache_pool) with beat(), and removes it with stop() when it
 * ends. A command runs when its last heartbeat is younger than austral_tools.status.ttl seconds.
 * The pool must be shared by the processes that beat and the processes that read (php-fpm and the worker in different
 * containers or servers: a Doctrine DBAL or Redis pool, not a filesystem pool local to each container).
 * An error of the cache pool never reaches the caller: beat() and stop() log it, getServiceIsRunByCommand() returns
 * false.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class ServicesStatusChecker
{
  /**
   * Command of the worker of Messenger.
   */
  public const string MESSENGER_WORKER = 'messenger:consume';

  /**
   * Prefix of the cache keys, followed by a hash of the command (":" is reserved in PSR-6 keys).
   */
  public const string CACHE_KEY_PREFIX = 'austral_tools.status.';

  /**
   * Default lifetime of a heartbeat, in seconds.
   */
  public const int DEFAULT_TTL = 30;

  /**
   * ServicesStatusChecker constructor
   *
   * @param CacheItemPoolInterface $cache  austral_tools.status.cache_pool
   * @param int                    $ttl    austral_tools.status.ttl, in seconds: lifetime of a heartbeat
   * @param ClockInterface|null    $clock  current time, the system time when null
   * @param LoggerInterface|null   $logger errors of the cache pool
   */
  public function __construct(
    private readonly CacheItemPoolInterface $cache,
    private readonly int $ttl = self::DEFAULT_TTL,
    private readonly ?ClockInterface $clock = null,
    private readonly ?LoggerInterface $logger = null,
  ) {
  }

  /**
   * getTtl
   *
   * @return int lifetime of a heartbeat, in seconds
   */
  public function getTtl(): int
  {
    return $this->ttl;
  }

  /**
   * beat
   * Records that the command runs now. An error of the cache pool is logged.
   *
   * @param string $command
   *
   * @return void
   */
  public function beat(string $command): void
  {
    try
    {
      $item = $this->cache->getItem(self::cacheKey($command));
      $item->set($this->now());
      $item->expiresAfter($this->ttl);
      if (!$this->cache->save($item))
      {
        $this->logger?->warning('The heartbeat of the command "{command}" could not be saved in the cache pool.', ['command' => $command]);
      }
    }
    catch (\Throwable $exception)
    {
      $this->logger?->warning('The heartbeat of the command "{command}" could not be saved in the cache pool: {message}', [
        'command' => $command,
        'message' => $exception->getMessage(),
        'exception' => $exception,
      ]);
    }
  }

  /**
   * stop
   * Records that the command stopped: its heartbeat is removed. An error of the cache pool is logged.
   *
   * @param string $command
   *
   * @return void
   */
  public function stop(string $command): void
  {
    try
    {
      $this->cache->deleteItem(self::cacheKey($command));
    }
    catch (\Throwable $exception)
    {
      $this->logger?->warning('The heartbeat of the command "{command}" could not be removed from the cache pool: {message}', [
        'command' => $command,
        'message' => $exception->getMessage(),
        'exception' => $exception,
      ]);
    }
  }

  /**
   * getServiceIsRunByCommand
   * The last heartbeat of the command is younger than the ttl. False without heartbeat, after stop(), or on an error of
   * the cache pool (never throws).
   *
   * @param string $command
   *
   * @return bool
   */
  public function getServiceIsRunByCommand(string $command): bool
  {
    try
    {
      $item = $this->cache->getItem(self::cacheKey($command));
      if (!$item->isHit())
      {
        return false;
      }
      $beat = $item->get();
      if (!\is_int($beat) && !\is_float($beat))
      {
        return false;
      }

      // A heartbeat slightly in the future (clocks of two servers) is recent
      return $this->now() - (float) $beat < $this->ttl;
    }
    catch (\Throwable $exception)
    {
      $this->logger?->warning('The heartbeat of the command "{command}" could not be read from the cache pool: {message}', [
        'command' => $command,
        'message' => $exception->getMessage(),
        'exception' => $exception,
      ]);

      return false;
    }
  }

  /**
   * cacheKey
   *
   * @param string $command
   *
   * @return string key of the heartbeat of the command in the cache pool
   */
  public static function cacheKey(string $command): string
  {
    return self::CACHE_KEY_PREFIX.hash('xxh128', $command);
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
