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

namespace Austral\ToolsBundle\Tests\DependencyInjection;

use Austral\ToolsBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

/**
 * Configuration austral_tools: default values and validation.
 */
#[CoversClass(Configuration::class)]
final class ConfigurationTest extends TestCase
{
  /**
   * testDefaultValues
   *
   * @return void
   */
  public function testDefaultValues(): void
  {
    self::assertSame(['status' => ['cache_pool' => 'cache.app', 'ttl' => 30]], $this->process([]));
  }

  /**
   * testStatus
   *
   * @return void
   */
  public function testStatus(): void
  {
    self::assertSame(
      ['status' => ['cache_pool' => 'cache.austral_status', 'ttl' => 60]],
      $this->process(['status' => ['cache_pool' => 'cache.austral_status', 'ttl' => 60]])
    );
    // The order of the keys follows the configuration given: compared without it
    self::assertEquals(['status' => ['cache_pool' => 'cache.app', 'ttl' => Configuration::MIN_TTL]], $this->process(['status' => ['ttl' => Configuration::MIN_TTL]]));
  }

  /**
   * invalidStatus
   *
   * @return iterable<string, array{array<string, mixed>}>
   */
  public static function invalidStatus(): iterable
  {
    yield 'empty pool' => [['cache_pool' => '']];
    yield 'pool null' => [['cache_pool' => null]];
    yield 'ttl shorter than two heartbeats' => [['ttl' => Configuration::MIN_TTL - 1]];
    yield 'ttl not an integer' => [['ttl' => '30s']];
    yield 'unknown option' => [['file' => 'var/services.status']];
  }

  /**
   * testInvalidStatus
   *
   * @param array<string, mixed> $status
   *
   * @return void
   */
  #[DataProvider('invalidStatus')]
  public function testInvalidStatus(array $status): void
  {
    $this->expectException(InvalidConfigurationException::class);

    $this->process(['status' => $status]);
  }

  /**
   * process
   *
   * @param array<string, mixed> $config
   *
   * @return array<string, mixed>
   */
  private function process(array $config): array
  {
    return new Processor()->processConfiguration(new Configuration(), [$config]);
  }
}
