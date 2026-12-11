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

namespace Austral\ToolsBundle\Tests\Services;

use Austral\ToolsBundle\Services\ServicesStatusChecker;
use Austral\ToolsBundle\Tests\Fixtures\FrozenClock;
use Austral\ToolsBundle\Tests\Fixtures\RecordingLogger;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * Heartbeats of the commands in a cache pool: beat, expiration, stop and errors of the pool.
 */
#[CoversClass(ServicesStatusChecker::class)]
final class ServicesStatusCheckerTest extends TestCase
{
  /**
   * @var FrozenClock
   */
  private FrozenClock $clock;

  /**
   * @var ArrayAdapter
   */
  private ArrayAdapter $cache;

  /**
   * setUp
   *
   * @return void
   */
  protected function setUp(): void
  {
    $this->clock = new FrozenClock();
    $this->cache = new ArrayAdapter();
  }

  /**
   * testNoHeartbeatIsStopped
   *
   * @return void
   */
  public function testNoHeartbeatIsStopped(): void
  {
    self::assertFalse($this->checker()->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testBeatIsRunning
   *
   * @return void
   */
  public function testBeatIsRunning(): void
  {
    $checker = $this->checker();
    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertTrue($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
    self::assertFalse($checker->getServiceIsRunByCommand('austral:other:command'), 'Each command has its own heartbeat.');
  }

  /**
   * testTheHeartbeatIsSharedThroughThePool
   * The worker beats, another process (php-fpm) reads: same pool, other instances.
   *
   * @return void
   */
  public function testTheHeartbeatIsSharedThroughThePool(): void
  {
    $this->checker()->beat(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertTrue($this->checker()->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testHeartbeatExpiresAfterTheTtl
   *
   * @return void
   */
  public function testHeartbeatExpiresAfterTheTtl(): void
  {
    $checker = $this->checker(ttl: 30);
    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);

    $this->clock->sleep(29.9);
    self::assertTrue($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));

    $this->clock->sleep(0.1);
    self::assertFalse($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER), 'A heartbeat as old as the ttl is expired.');

    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);
    self::assertTrue($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER), 'A new beat runs again.');
  }

  /**
   * testHeartbeatInTheFutureIsRunning
   * The clocks of two servers differ slightly.
   *
   * @return void
   */
  public function testHeartbeatInTheFutureIsRunning(): void
  {
    $this->checker()->beat(ServicesStatusChecker::MESSENGER_WORKER);
    $this->clock->sleep(-2);

    self::assertTrue($this->checker()->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testStop
   *
   * @return void
   */
  public function testStop(): void
  {
    $checker = $this->checker();
    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);
    $checker->stop(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertFalse($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
    self::assertFalse($this->cache->hasItem(ServicesStatusChecker::cacheKey(ServicesStatusChecker::MESSENGER_WORKER)));
  }

  /**
   * testStopWithoutHeartbeat
   *
   * @return void
   */
  public function testStopWithoutHeartbeat(): void
  {
    $checker = $this->checker();
    $checker->stop(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertFalse($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testTheBeatIsSavedWithTheTtlAsLifetime
   * The pool forgets the heartbeat by itself after the ttl.
   *
   * @return void
   */
  public function testTheBeatIsSavedWithTheTtlAsLifetime(): void
  {
    $item = $this->createMock(CacheItemInterface::class);
    $item->expects(self::once())->method('set')->with((float) $this->clock->now()->format('U.u'))->willReturnSelf();
    $item->expects(self::once())->method('expiresAfter')->with(45)->willReturnSelf();
    $pool = $this->createMock(CacheItemPoolInterface::class);
    $pool->expects(self::once())->method('getItem')->with(ServicesStatusChecker::cacheKey(ServicesStatusChecker::MESSENGER_WORKER))->willReturn($item);
    $pool->expects(self::once())->method('save')->with($item)->willReturn(true);

    new ServicesStatusChecker($pool, 45, $this->clock)->beat(ServicesStatusChecker::MESSENGER_WORKER);
  }

  /**
   * testABeatNotSavedIsLogged
   *
   * @return void
   */
  public function testABeatNotSavedIsLogged(): void
  {
    $item = $this->createStub(CacheItemInterface::class);
    $item->method('set')->willReturnSelf();
    $item->method('expiresAfter')->willReturnSelf();
    $pool = $this->createStub(CacheItemPoolInterface::class);
    $pool->method('getItem')->willReturn($item);
    $pool->method('save')->willReturn(false);
    $logger = $this->logger();

    new ServicesStatusChecker($pool, 30, $this->clock, $logger)->beat(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertSame(['The heartbeat of the command "messenger:consume" could not be saved in the cache pool.'], $logger->messages);
  }

  /**
   * testTheCacheKeyIsValidForPsr6
   * ":" is reserved in PSR-6 keys.
   *
   * @return void
   */
  public function testTheCacheKeyIsValidForPsr6(): void
  {
    $key = ServicesStatusChecker::cacheKey(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertStringStartsWith(ServicesStatusChecker::CACHE_KEY_PREFIX, $key);
    self::assertMatchesRegularExpression('/^[A-Za-z0-9_.]+$/', $key);
    self::assertNotSame($key, ServicesStatusChecker::cacheKey('austral:other:command'));
  }

  /**
   * testAnUnexpectedValueIsStopped
   *
   * @return void
   */
  public function testAnUnexpectedValueIsStopped(): void
  {
    $item = $this->cache->getItem(ServicesStatusChecker::cacheKey(ServicesStatusChecker::MESSENGER_WORKER));
    $this->cache->save($item->set('run'));

    self::assertFalse($this->checker()->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testAnErrorOfThePoolIsNeverThrown
   *
   * @return void
   */
  public function testAnErrorOfThePoolIsNeverThrown(): void
  {
    $pool = $this->createStub(CacheItemPoolInterface::class);
    $pool->method('getItem')->willThrowException(new \RuntimeException('Connection refused'));
    $pool->method('deleteItem')->willThrowException(new \RuntimeException('Connection refused'));
    $logger = $this->logger();
    $checker = new ServicesStatusChecker($pool, 30, $this->clock, $logger);

    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);
    $checker->stop(ServicesStatusChecker::MESSENGER_WORKER);
    self::assertFalse($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));

    self::assertCount(3, $logger->messages);
    foreach ($logger->messages as $message)
    {
      self::assertStringContainsString('"messenger:consume"', $message);
      self::assertStringContainsString('Connection refused', $message);
    }
  }

  /**
   * testAnErrorOfThePoolWithoutLogger
   *
   * @return void
   */
  public function testAnErrorOfThePoolWithoutLogger(): void
  {
    $pool = $this->createStub(CacheItemPoolInterface::class);
    $pool->method('getItem')->willThrowException(new \RuntimeException('Connection refused'));
    $pool->method('deleteItem')->willThrowException(new \RuntimeException('Connection refused'));
    $checker = new ServicesStatusChecker($pool);

    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);
    $checker->stop(ServicesStatusChecker::MESSENGER_WORKER);
    self::assertFalse($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * testWithoutClockTheSystemTimeIsUsed
   *
   * @return void
   */
  public function testWithoutClockTheSystemTimeIsUsed(): void
  {
    $checker = new ServicesStatusChecker($this->cache);
    $checker->beat(ServicesStatusChecker::MESSENGER_WORKER);

    self::assertSame(ServicesStatusChecker::DEFAULT_TTL, $checker->getTtl());
    self::assertTrue($checker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER));
  }

  /**
   * logger
   *
   * @return RecordingLogger
   */
  private function logger(): RecordingLogger
  {
    return new RecordingLogger();
  }

  /**
   * checker
   *
   * @param int $ttl
   *
   * @return ServicesStatusChecker
   */
  private function checker(int $ttl = 30): ServicesStatusChecker
  {
    return new ServicesStatusChecker($this->cache, $ttl, $this->clock);
  }
}
