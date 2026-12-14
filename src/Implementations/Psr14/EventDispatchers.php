<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr14;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr14\EventDispatchersContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class EventDispatchers extends Implementation implements EventDispatchersContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?EventDispatcherInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        // psr-mock/event-dispatcher-implementation is not published yet. Its candidate goes here, ahead of the others, when it is.

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/event-dispatcher',
            version: '^4.3 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\EventDispatcher\EventDispatcher'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'league/event',
            version: '^3.0',
            builder: static fn (string $class = '\League\Event\EventDispatcher'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?EventDispatcherInterface
    {
        if (self::$using instanceof EventDispatcherInterface) {
            return self::$using;
        }

        return Discover::eventDispatcher();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::eventDispatchers();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?EventDispatcherInterface
    {
        if (self::$using instanceof EventDispatcherInterface) {
            return self::$using;
        }

        return Discover::eventDispatcher(singleton: true);
    }

    #[Override]
    public static function use(?EventDispatcherInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?EventDispatcherInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'yiisoft/event-dispatcher',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'carlosas/simple-event-dispatcher',
            version: '^0.1.0 | ^0.2',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'hyperf/event',
            version: '^3.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'typo3/cms-core',
            version: '^11.0 | ^12.0 | ^13.0 | ^14.0',
            builder: static fn (): null => null,
        ));
    }
}
