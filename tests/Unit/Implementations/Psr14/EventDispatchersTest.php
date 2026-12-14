<?php

declare(strict_types=1);

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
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

dataset('installed implementations', [
    'symfony/event-dispatcher',
    'league/event',
]);

it('lists its candidates in priority order', function (): void {
    expect(array_keys(EventDispatchers::candidates()->all()))->toBe([
        'symfony/event-dispatcher',
        'league/event',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(EventDispatchers::allCandidates()->all()))->toBe([
        ...array_keys(EventDispatchers::candidates()->all()),
        'yiisoft/event-dispatcher',
        'carlosas/simple-event-dispatcher',
        'hyperf/event',
        'typo3/cms-core',
    ]);
});

it('does not build a dispatcher that has to be given a listener provider', function (string $package): void {
    expect(EventDispatchers::candidates()->has($package))->toBeFalse()
        ->and(EventDispatchers::allCandidates()->has($package))->toBeTrue();
})->with(['yiisoft/event-dispatcher', 'carlosas/simple-event-dispatcher', 'hyperf/event', 'typo3/cms-core']);

it('starts the range of a package at the right release', function (string $package, string $without, string $with): void {
    $version = EventDispatchers::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies($with, $version))->toBeTrue()
        ->and(Semver::satisfies($without, $version))->toBeFalse();
})->with([
    'hyperf/event at 3.0, the first release for PHP 8' => ['hyperf/event', '2.2.33', '3.0.0'],
    'typo3/cms-core at 11, the oldest major that installs on PHP 8.2' => ['typo3/cms-core', '10.4.37', '11.5.41'],
]);

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (EventDispatchers::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = EventDispatchers::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    EventDispatchers::prefer($package);

    expect($built)->toBeInstanceOf(EventDispatcherInterface::class)
        ->and(Discover::eventDispatcher())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('returns the same candidates collection on every call', function (): void {
    expect(EventDispatchers::candidates())->toBe(EventDispatchers::candidates())
        ->and(EventDispatchers::allCandidates())->toBe(EventDispatchers::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    EventDispatchers::prefer('pestphp/pest');

    expect(EventDispatchers::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(EventDispatchers::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(EventDispatchers::discover())->toBeNull()
        ->and(EventDispatchers::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(EventDispatcherInterface::class)),
    ]));

    expect(EventDispatchers::discover())->toBeInstanceOf(EventDispatcherInterface::class)->not->toBe(EventDispatchers::discover());
});

it('returns one instance from singleton()', function (): void {
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(EventDispatcherInterface::class)),
    ]));

    expect(EventDispatchers::singleton())->toBeInstanceOf(EventDispatcherInterface::class)->toBe(EventDispatchers::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(EventDispatcherInterface::class);
    EventDispatchers::use($instance);

    expect(EventDispatchers::discover())->toBe($instance)
        ->and(EventDispatchers::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(EventDispatcherInterface::class);
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    EventDispatchers::use(mock(EventDispatcherInterface::class));
    EventDispatchers::use(null);

    expect(EventDispatchers::using())->toBeNull()
        ->and(EventDispatchers::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    EventDispatchers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), EventDispatchers::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
