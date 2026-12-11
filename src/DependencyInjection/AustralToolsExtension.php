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

use Austral\ToolsBundle\Services\ServicesStatusChecker;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;

/**
 * Austral ToolsExtension.
 *
 * Bridges: Resources/config/bridge/messenger.yaml when symfony/messenger is installed (heartbeat of the worker).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @final
 */
class AustralToolsExtension extends Extension
{
  /**
   * AustralToolsExtension constructor
   *
   * @param bool|null $messenger symfony/messenger is installed, detected when null (the tests force it)
   */
  public function __construct(
    private readonly ?bool $messenger = null,
  ) {
  }

  /**
   * load
   *
   * @param array<array-key, mixed> $configs
   * @param ContainerBuilder        $container
   *
   * @return void
   *
   * @throws \Exception when a configuration file cannot be loaded
   */
  public function load(array $configs, ContainerBuilder $container): void
  {
    $config = $this->processConfiguration(new Configuration(), $configs);

    $loader = new YamlFileLoader($container, new FileLocator(__DIR__.'/../Resources/config'));
    $loader->load('services.yaml');
    $container->getDefinition(ServicesStatusChecker::class)
      ->setArgument('$cache', new Reference($config['status']['cache_pool']))
      ->setArgument('$ttl', $config['status']['ttl']);

    if ($this->messenger ?? class_exists(WorkerRunningEvent::class))
    {
      $loader->load('bridge/messenger.yaml');
    }
  }

  /**
   * @return string
   */
  public function getNamespace(): string
  {
    return 'https://austral.dev/schema/dic/austral_tools';
  }
}
