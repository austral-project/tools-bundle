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

namespace Austral\ToolsBundle\DependencyInjection;

use Austral\ToolsBundle\Bridge\Messenger\WorkerHeartbeatListener;
use Austral\ToolsBundle\Services\ServicesStatusChecker;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Austral Tools Configuration.
 *
 * austral_tools:
 *   status:
 *     cache_pool:   cache pool (PSR-6) of the heartbeats of the commands (worker messenger:consume), shared by the
 *                   worker and the application when they run in different containers or servers
 *     ttl:          seconds after which a command without heartbeat is seen as stopped
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @final
 */
class Configuration implements ConfigurationInterface
{
  /**
   * Minimum ttl: twice the interval of the heartbeats of the worker.
   */
  public const int MIN_TTL = 2 * WorkerHeartbeatListener::INTERVAL;

  /**
   * {@inheritdoc}
   */
  public function getConfigTreeBuilder(): TreeBuilder
  {
    $treeBuilder = new TreeBuilder('austral_tools');
    $treeBuilder->getRootNode()
      ->addDefaultsIfNotSet()
      ->children()
        ->arrayNode('status')
          ->addDefaultsIfNotSet()
          ->children()
            ->scalarNode('cache_pool')->cannotBeEmpty()->defaultValue('cache.app')->info('Cache pool (PSR-6) of the heartbeats of the commands, shared by the worker and the application when they run in different containers or servers')->end()
            ->integerNode('ttl')->min(self::MIN_TTL)->defaultValue(ServicesStatusChecker::DEFAULT_TTL)->info('Seconds after which a command without heartbeat is seen as stopped')->end()
          ->end()
        ->end()
      ->end();

    return $treeBuilder;
  }
}
