<?php

declare(strict_types=1);

namespace App\Tests;

use App\DTO\Event;
use App\Service\EventLoader;
use App\Service\FakeEventSource;
use App\Service\InMemoryEventStorage;
use App\Service\InMemoryLockManager;
use App\Service\InMemoryRateLimiter;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class EventLoaderTest extends TestCase
{
    public function test_it_loads_and_stores_events(): void
    {
        $source = new FakeEventSource(
            name: 'source_1',
            events: [
                new Event(1, 'source_1', []),
                new Event(2, 'source_1', []),
                new Event(3, 'source_1', []),
            ]
        );

        $storage = new InMemoryEventStorage();
        $lock = new InMemoryLockManager();
        $rateLimiter = new InMemoryRateLimiter();
        $logger = new NullLogger();

        $loader = new EventLoader(
            sources: [$source],
            storage: $storage,
            lockManager: $lock,
            rateLimiter: $rateLimiter,
            logger: $logger
        );

        $loader->runOnce();

        $this->assertSame(3, $storage->getLastEventId('source_1'));
        $this->assertCount(3, $storage->all('source_1'));
    }

    public function test_it_does_not_fetch_already_processed_events(): void
    {
        $source = new FakeEventSource(
            name: 'source_1',
            events: [
                new Event(1, 'source_1', []),
                new Event(2, 'source_1', []),
                new Event(3, 'source_1', []),
            ]
        );

        $storage = new InMemoryEventStorage();
        $storage->updateLastEventId('source_1', 2);

        $lock = new InMemoryLockManager();
        $rateLimiter = new InMemoryRateLimiter();
        $logger = new NullLogger();

        $loader = new EventLoader(
            sources: [$source],
            storage: $storage,
            lockManager: $lock,
            rateLimiter: $rateLimiter,
            logger: $logger
        );

        $loader->runOnce();

        $this->assertSame(3, $storage->getLastEventId('source_1'));
        $this->assertCount(1, $storage->all('source_1')); // only event 3
    }

    public function test_it_handles_empty_response(): void
    {
        $source = new FakeEventSource(
            name: 'source_1',
            events: []
        );

        $storage = new InMemoryEventStorage();
        $lock = new InMemoryLockManager();
        $rateLimiter = new InMemoryRateLimiter();
        $logger = new NullLogger();

        $loader = new EventLoader(
            sources: [$source],
            storage: $storage,
            lockManager: $lock,
            rateLimiter: $rateLimiter,
            logger: $logger
        );

        $loader->runOnce();

        $this->assertSame(0, $storage->getLastEventId('source_1'));
        $this->assertCount(0, $storage->all('source_1'));
    }

    public function test_it_logs_when_source_is_unavailable(): void
    {
        $source = new FakeEventSource(
            name: 'source_1',
            events: [],
            available: false
        );

        $storage = new InMemoryEventStorage();
        $lock = new InMemoryLockManager();
        $rateLimiter = new InMemoryRateLimiter();

        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())->method('warning');

        $loader = new EventLoader(
            sources: [$source],
            storage: $storage,
            lockManager: $lock,
            rateLimiter: $rateLimiter,
            logger: $logger
        );

        $loader->runOnce();
    }
}
