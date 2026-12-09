<?php

declare(strict_types=1);

use Psr\EventDispatcher\EventDispatcherInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr14\EventDispatchers;

beforeEach(function (): void {
    foreach ([EventDispatchers::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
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

it('adds to the list allCandidates() already returned', function (): void {
    $all = EventDispatchers::allCandidates();

    EventDispatchers::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = EventDispatchers::allCandidates();

    EventDispatchers::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('symfony/event-dispatcher'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = EventDispatchers::allCandidates();

    EventDispatchers::prefer('league/event');

    expect(array_key_first($all->all()))->toBe('league/event');
});

it('shares its singleton with Discover', function (): void {
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(EventDispatcherInterface::class)),
    ]));

    expect(EventDispatchers::singleton())->toBe(Discover::eventDispatcher(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::use($instance);

    EventDispatchers::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    EventDispatchers::prefer('vendor/custom');
    EventDispatchers::set(CandidatesCollection::create());

    expect(EventDispatchers::using())->toBe($instance);
});
