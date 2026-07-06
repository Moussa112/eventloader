<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\EventStorageInterface;
use App\DTO\Event;

final class InMemoryEventStorage implements EventStorageInterface
{
    /**
     * @var array<string, Event[]>
     */
    private array $events = [];

    /**
     * @var array<string, int>
     */
    private array $lastEventIds = [];

    /**
     * @param Event[] $events
     */
    public function save(array $events): void
    {
        foreach ($events as $event) {
            $this->events[$event->source][] = $event;
        }
    }

    public function getLastEventId(string $source): int
    {
        return $this->lastEventIds[$source] ?? 0;
    }

    public function updateLastEventId(string $source, int $lastEventId): void
    {
        $this->lastEventIds[$source] = $lastEventId;
    }

    /**
     * Helper method for tests.
     *
     * @return Event[]
     */
    public function all(string $source): array
    {
        return $this->events[$source] ?? [];
    }
}
