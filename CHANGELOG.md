# Changelog

All notable changes to this bundle are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). All Austral bundles share the same major and minor version.

## [Unreleased]

### Added

- `add_in_array` is also available as a Twig filter (it was only a function).
- `Command::setEventDispatcher()`: the event dispatcher of the Austral base command is injected by a setter call in the service definition.
- Heartbeat of the Messenger worker: `Bridge\Messenger\WorkerHeartbeatListener` (tag `kernel.event_listener` on `WorkerStartedEvent`, `WorkerRunningEvent` and `WorkerStoppedEvent`, loaded only when symfony/messenger is installed) records a heartbeat of `messenger:consume` when the worker starts, at most every 5 seconds while it runs, and removes it when it stops. The worker is seen from another container or server than the application when both use a shared cache pool.
- `ServicesStatusChecker::beat()` and `stop()`, constants `ServicesStatusChecker::MESSENGER_WORKER` (`messenger:consume`) and `DEFAULT_TTL`.
- Configuration `austral_tools.status.cache_pool` (cache pool PSR-6 of the heartbeats, `cache.app` by default) and `austral_tools.status.ttl` (seconds after which a command without heartbeat is seen as stopped, 30 by default, 10 minimum).

### Changed

- **BREAKING** Gedmo listeners: only `Gedmo\Sortable\SortableListener` and `Gedmo\Timestampable\TimestampableListener` are registered (attributes, tag `doctrine.event_listener`, clock of the application), under their class name instead of `gedmo.listener.sortable` and `gedmo.listener.timestampable`. The listeners tree, translatable, sluggable and loggable of 3.1 are no longer registered.
- **BREAKING** Every PHP file is in strict mode (`declare(strict_types=1)`): a scalar of the wrong type given to a method of the bundle (an `int` for a `string`, a numeric string for an `int`…) throws a `TypeError` instead of being converted
- Support for **Symfony 7.4 LTS** (PHP **≥ 8.4**).
- CI matrix for PHP 8.4/8.5 + PHPUnit Bridge.
- Base unit tests and quality tooling (PHPStan, Rector).
- **BREAKING** Services are defined explicitly (no autowiring, no autoconfiguration). Service ids named after a class (`Austral\ToolsBundle\…`) are private: use the public `austral.tools.debug` and `austral.tools.status-checker` aliases to get a service from the container. Autowiring a class of the bundle in an application still works.
- **BREAKING** The Austral base command (`Austral\ToolsBundle\Command\Base\Command`) no longer uses the service container: a command receives its dependencies through its constructor, and the event dispatcher through `setEventDispatcher()`.
- **BREAKING** `ServicesStatusChecker` keeps the heartbeats of the commands in a cache pool instead of the file `var/services.status` written by `ps aux | grep` (the worker was not seen when it ran in another container than the application). Its constructor receives the cache pool, the ttl, an optional clock (`Psr\Clock\ClockInterface`) and an optional logger, instead of the project folder and the list of services. `getServiceIsRunByCommand()` keeps its signature: true when the last heartbeat of the command is younger than the ttl, false otherwise or on an error of the cache pool (it no longer throws).
- **BREAKING** `AustralTools::unHumanizeSize()` returns an `int` (it was `float|int`), and `0` for a text that is not exactly a size (`5To`, `500octets`).
- Dependencies: `psr/cache`, `psr/clock` and `psr/log` are required (used directly by `ServicesStatusChecker`); `symfony/messenger` is suggested.
- Structure recommended by Symfony: `config/` at the root of the package (`AustralToolsBundle::getPath()`).

### Fixed

- `ConsoleEvent`: namespace fixed (`Austral\ToolsBundle\…`), the class could not be autoloaded.
- The Twig test `instanceof` accepts any value: it threw a `TypeError` for every object that is not an `\IteratorAggregate`. An unknown class returns `false` instead of throwing a `\ReflectionException`.
- `AustralTools::unHumanizeSize()` reads the decimals and a space before the unit (`1.5 Go`, `1,5Go`, `10 Mo`), as written by `humanizeSize()`: `1.5Go` returned 5 GB, and `10 Mo` returned 0. A number without unit is in bytes.
- `AustralTools::flattenArray()` no longer throws a `TypeError` on an array that contains a list. The key of a list no longer ends with the delimiter when it is not `.` (`a_c` instead of `a_c_`).
- `AustralTools::replaceKeyByValue()` replaces a key whose value is `0`.

### Removed

- **BREAKING** `Command::setContainer()` and the `$container` property of the Austral base command: inject the services that the command uses instead.
- **BREAKING** `Command::$initEntityMapping`: no longer read (the entity mapping builds itself on first access, see entity-bundle).
- **BREAKING** `AustralTools::getValueByKey()`: use `valueByKey()`, which takes the same arguments.
- **BREAKING** `AustralTools::encrypte()` and `decrypte()`: they did not encrypt securely (a repeating XOR key, a fixed "random" key written into the result, no integrity check) and `encrypte()` reseeded the random generator of the whole process with `srand(0)`. No Austral bundle uses them. Use `sodium_crypto_secretbox()` instead (see UPGRADE-4.0).
- **BREAKING** `AustralTools::arrayByFlatten()`: it added an `element` level to the result, and no Austral bundle uses it.
- **BREAKING** `Exception\AccessDeniedAndRedirectException`: never thrown nor caught by Austral.
- `ConsoleEventSubscriber`: its listeners were empty and it was never registered as a service.
- **BREAKING** The command `austral:tools:status-checker` (`Command\StatusChecker`, `austral.tools.status-checker.command`): the worker records its own heartbeat. Remove it from your supervisor or Docker Compose configuration.
- **BREAKING** `ServicesStatusChecker::write()`, `read()` and `getSleep()`, and the status file `var/services.status`.
- **BREAKING** The parameter `austral.tools.services` (list of the commands watched by `ps`).
- The `twig.extension.tools` alias is no longer public.
- `symfony/contracts` dependency: not used by the bundle. As a meta-package, it replaced the individual `symfony/*-contracts` packages, which hid them from composer-require-checker in the bundles depending on tools-bundle.

## [3.1.1] - 2022-12-16

- Add return execute command
- Add ConsoleErrorEvent if exception
- Add array to string function in tools

## [3.1.0] - 2022-09-17

- Updated bundles version to 3.1

## [3.0.0] - 2021-02-10

- Created new repository and new branch in to Github
- Changed the project License to the MIT
- Writing and publish documentation
- Add to Packagist Service for installation with composer

## 2.x and 1.x

These versions were not open source and have no public documentation.

[Unreleased]: https://github.com/austral-project/tools-bundle/compare/v3.1.3...4.x
[3.1.1]: https://github.com/austral-project/tools-bundle/compare/v3.1.0...v3.1.1
[3.1.0]: https://github.com/austral-project/tools-bundle/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/austral-project/tools-bundle/releases/tag/v3.0.0
