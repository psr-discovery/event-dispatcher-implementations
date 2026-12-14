**Lightweight library that discovers available [PSR-14 Event Dispatcher](https://www.php-fig.org/psr/psr-14/) implementations by searching for a list of well-known packages that implement the relevant interface, and returns an instance of the first one that is found.**

![coverage](https://raw.githubusercontent.com/psr-discovery/event-dispatcher-implementations/coverlint/coverage.svg)

This package is part of the [PSR Discovery](https://github.com/psr-discovery) utility suite, which also supports [PSR-20 Clocks](https://github.com/psr-discovery/clock-implementations), [PSR-18 HTTP Clients](https://github.com/psr-discovery/http-client-implementations), [PSR-17 HTTP Factories](https://github.com/psr-discovery/http-factory-implementations), [PSR-16 Simple Caches](https://github.com/psr-discovery/simple-cache-implementations), [PSR-11 Containers](https://github.com/psr-discovery/container-implementations), [PSR-6 Caches](https://github.com/psr-discovery/cache-implementations) and [PSR-3 Logs](https://github.com/psr-discovery/log-implementations).

This is largely intended for inclusion in libraries like SDKs that wish to support PSR-14 Event Dispatchers without requiring hard dependencies on specific implementations or demanding extra configuration by users.

-   [Requirements](#requirements)
-   [Implementations](#implementations)
-   [Installation](#installation)
-   [Usage](#usage)
-   [Handling Failures](#handling-failures)
-   [Singletons](#singletons)
-   [Mocking Priority](#mocking-priority)
-   [Preferring an Implementation](#preferring-an-implementation)
-   [Using a Specific Implementation](#using-a-specific-implementation)

## Requirements

-   PHP 8.2+
-   Composer 2.0+

Successful discovery requires the presence of a compatible implementation in the host application. This library does not install any implementations for you.

## Implementations

The following `psr/event-dispatcher-implementation` implementations are discovered and instantiated automatically:

-   [league/event](https://github.com/thephpleague/event) ^3.0
-   [symfony/event-dispatcher](https://github.com/symfony/event-dispatcher) ^4.3 | ^5.0 | ^6.0 | ^7.0 | ^8.0

The following implementations can be discovered, but require manual instantiation due to their configuration requirements:

-   [carlosas/simple-event-dispatcher](https://github.com/carlosas/simple-event-dispatcher) ^0.1.0 | ^0.2
-   [hyperf/event](https://github.com/hyperf/event) ^3.0
-   [typo3/cms-core](https://github.com/TYPO3-CMS/core) ^11.0 | ^12.0 | ^13.0 | ^14.0
-   [yiisoft/event-dispatcher](https://github.com/yiisoft/event-dispatcher) ^1.0

If [a particular implementation](https://packagist.org/providers/psr/event-dispatcher-implementation) is missing that you'd like to see, please open a pull request adding support.

## Installation

```bash
composer require psr-discovery/event-dispatcher-implementations
```

## Usage

```php
use PsrDiscovery\Discover;

// Return an instance of the first discovered PSR-14 Event Dispatcher implementation.
$eventDispatcher = Discover::eventDispatcher();

// Dispatch an event using the discovered Event Dispatcher.
$eventDispatcher->dispatch(...);
```

You can also use `Discover::eventDispatchers()` to retrieve an array with all discovered implementations. This is useful if you want to support implementations that can't be instantiated without configuration.

```php
use PsrDiscovery\Discover;

$eventDispatchers = Discover::eventDispatchers();

foreach ($eventDispatchers as $eventDispatcher) {
    echo sprintf('Discovered %s (supports %s)', $eventDispatcher->getPackage(), $eventDispatcher->getVersion());
}
```

## Handling Failures

If the library is unable to discover a suitable PSR-14 implementation, the `Discover::eventDispatcher()` discovery method will simply return `null`. This allows you to handle the failure gracefully, for example by falling back to a default implementation.

Example:

```php
use PsrDiscovery\Discover;

$eventDispatcher = Discover::eventDispatcher();

if ($eventDispatcher === null) {
    // No suitable Event Dispatcher implementation was discovered.
    // Fall back to a default implementation.
    $eventDispatcher = new DefaultEventDispatcher();
}
```

## Singletons

By default, the `Discover::eventDispatcher()` method will always return a new instance of the discovered implementation. If you wish to use a singleton instance instead, simply pass `true` to the `$singleton` parameter of the discovery method.

Example:

```php
use PsrDiscovery\Discover;

// $eventDispatcher1 !== $eventDispatcher2 (default)
$eventDispatcher1 = Discover::eventDispatcher();
$eventDispatcher2 = Discover::eventDispatcher();

// $eventDispatcher1 === $eventDispatcher2
$eventDispatcher1 = Discover::eventDispatcher(singleton: true);
$eventDispatcher2 = Discover::eventDispatcher(singleton: true);
```

## Mocking Priority

This library will give priority to searching for a known, available mocking library before searching for a real implementation. This is to allow for easier testing of code that uses this library.

The expectation is that these mocking libraries will always be installed as development dependencies, and therefore if they are available, they are intended to be used.

No PSR-14 mocking library is supported yet. Support for one from [psr-mock](https://github.com/psr-mock) is planned.

## Preferring an Implementation

If you wish to prefer a specific implementation over others, you can `prefer()` it by package name:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr14\EventDispatchers;

// Prefer a specific implementation of PSR-14 over others.
EventDispatchers::prefer('league/event');

// Return an instance of League\Event\EventDispatcher,
// or the next available from the list of candidates,
// Returns null if none are discovered.
$dispatcher = Discover::eventDispatcher();
```

This will cause the `eventDispatcher()` method to return the preferred implementation if it is available, otherwise, it will fall back to the default behavior.

Note that assigning a preferred implementation will give it priority over the default preference of mocking libraries.

## Using a Specific Implementation

If you wish to skip discovery and supply the implementation yourself, pass an instance to `use()`:

```php
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr14\EventDispatchers;

// Use this instance instead of discovering one.
EventDispatchers::use(new \League\Event\EventDispatcher());

// Returns the instance passed to use().
$dispatcher = Discover::eventDispatcher();

// Pass null to return to normal discovery.
EventDispatchers::use(null);
```

The `eventDispatcher()` method returns that same instance on every call, with or without `singleton: true`, until you pass `null` to `use()`. `EventDispatchers::using()` returns the instance currently in use, or `null`.

---

This library is not produced or endorsed by, or otherwise affiliated with, the PHP-FIG.
