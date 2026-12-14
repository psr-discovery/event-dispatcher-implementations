# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.5.0] - 2026-12-13

### Added

-   `Discover::eventDispatchers()` lists [`hyperf/event`](https://github.com/hyperf/event) `^3.0` and [`typo3/cms-core`](https://github.com/TYPO3-CMS/core) `^11.0 | ^12.0 | ^13.0 | ^14.0`. Neither is instantiated: both dispatchers have to be given a listener provider, and neither can take a listener afterwards.

## [1.4.0] - 2026-12-12

### Removed

-   The candidate for `psr-mock/event-dispatcher-implementation`. No package of that name has been published, so it never matched. It returns when the package exists.

## [1.3.0] - 2026-12-08

### Added

-   `EventDispatchers::using()` returns the instance set with `use()`, and `Discover::eventDispatcher()` now returns that instance instead of ignoring it.
-   Support for `symfony/event-dispatcher` 8 and `carlosas/simple-event-dispatcher` 0.2.

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   `EventDispatchers::singleton()` and `Discover::eventDispatcher(singleton: true)` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.

### Fixed

-   `EventDispatchers::prefer()` no longer discards the default candidates when it is the first call made to the registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   `EventDispatchers::allCandidates()` and `Discover::eventDispatchers()` now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.
-   `yiisoft/event-dispatcher` and `carlosas/simple-event-dispatcher` need a listener provider to be constructed, so they were always skipped. They moved to the candidates that need configuration: `EventDispatchers::allCandidates()` and `Discover::eventDispatchers()` still list them, and `Discover::eventDispatcher()` no longer tries to build them.

## [1.2.0] - 2024-12-05

### Changed

-   Bump minimum supported PHP version to 8.2.

## [1.1.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1.

## [1.1.0] - 2024-03-04

### Added

-   Support Symfony 7.0 components — [\@JanMikes](https://github.com/JanMikes) ([\#4](https://github.com/psr-discovery/event-dispatcher-implementations/pull/4))

## [1.0.0] - 2023-03-27

### Added

-   First release.
