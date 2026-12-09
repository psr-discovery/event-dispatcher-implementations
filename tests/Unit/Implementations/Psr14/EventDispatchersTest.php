<?php

declare(strict_types=1);

use Psr\EventDispatcher\EventDispatcherInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr14\EventDispatchers;

beforeEach(function (): void {
    foreach ([EventDispatchers::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'singleton', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    EventDispatchers::prefer('league/event');

    $packages = array_keys(EventDispatchers::candidates()->all());

    expect($packages[0] ?? null)->toBe('league/event');
    expect($packages)->toContain('symfony/event-dispatcher');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::use($instance);

    expect(EventDispatchers::using())->toBe($instance);
});

it('makes Discover::eventDispatcher() return the instance passed to use()', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::use($instance);

    expect(Discover::eventDispatcher())->toBe($instance);
});
