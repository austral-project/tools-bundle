# Austral Tools

[![Version](https://img.shields.io/packagist/v/austral/tools-bundle?label=version)](https://packagist.org/packages/austral/tools-bundle)
[![CI](https://github.com/austral-project/tools-bundle/actions/workflows/ci.yml/badge.svg?branch=4.x)](https://github.com/austral-project/tools-bundle/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/austral/tools-bundle/php?version=4.x-dev)](https://packagist.org/packages/austral/tools-bundle)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/tools-bundle)](LICENSE)

Austral Tools function and Abstract Class squelette

> This bundle is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.

## Requirements

- PHP 8.4 or higher
- Symfony 7.4

## Installation

```bash
composer require austral/tools-bundle
```

If you do not use Symfony Flex, register the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
];
```

## Configuration

```yaml
# config/packages/austral_tools.yaml
austral_tools:
    status:
        # Cache pool (PSR-6) of the heartbeats of the commands (worker messenger:consume)
        cache_pool: cache.app
        # Seconds after which a command without heartbeat is seen as stopped (10 minimum)
        ttl: 30
```

## Status of the Messenger worker

Other Austral bundles (email-bundle, notify-bundle) send with Messenger only when a worker `messenger:consume` runs, and at once otherwise. They ask `ServicesStatusChecker` (public alias `austral.tools.status-checker`):

```php
$running = $statusChecker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER);
```

When symfony/messenger is installed, the worker records a heartbeat in the cache pool `austral_tools.status.cache_pool`: when it starts, then at most every 5 seconds while it runs (after each message and each idle loop). The heartbeat is removed when the worker stops. The worker runs while its last heartbeat is younger than `austral_tools.status.ttl` seconds: a worker killed without stopping (`kill -9`, container removed) is seen as stopped after the ttl. No other command is needed.

`getServiceIsRunByCommand()` never throws: without heartbeat, or on an error of the cache pool (logged), it returns `false` and the bundles send at once.

### Worker and application in different containers or servers

The default pool `cache.app` is a folder of `var/cache`: it works only when the worker and php-fpm share this folder (same container or server, or a shared volume). Otherwise, **use a pool shared by both**, for example in the database or in Redis:

```yaml
# config/packages/cache.yaml
framework:
    cache:
        default_doctrine_dbal_provider: doctrine.dbal.default_connection
        pools:
            cache.austral_status:
                adapter: cache.adapter.doctrine_dbal
            # or, with Redis:
            # cache.austral_status:
            #     adapter: cache.adapter.redis
            #     provider: '%env(REDIS_URL)%'

# config/packages/austral_tools.yaml
austral_tools:
    status:
        cache_pool: cache.austral_status
```

With `cache.adapter.doctrine_dbal`, the table `cache_items` is created on first use, or added to your migrations by `doctrine:migrations:diff`.

### Good to know

- A message handled for longer than the ttl hides the worker until the message ends (the heartbeat is recorded between two messages): raise `ttl` if your messages are long.
- With several workers, the one that stops removes the heartbeat: the others record it again within 5 seconds.
- A heartbeat lost (cache cleared, Redis restarted) comes back within 5 seconds.
- Another long-running command can record its own heartbeat with `beat('my:command')` and `stop('my:command')`.

## Usage

<!-- Minimal, concrete example. -->

## Documentation

The full documentation is available at https://austral.dev.

## Versions

| Bundle | Symfony | PHP | Branch |
|--------|---------|-----|---------|
| 4.x    | 7.4     | ≥ 8.4 | `4.x` |
| 3.1    | 5.4 / 6.4 | ≥ 8.0 | `3.1` (maintenance) |

See the [CHANGELOG](CHANGELOG.md) and, to upgrade from 3.1, [UPGRADE-4.0](UPGRADE-4.0.md).

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).
