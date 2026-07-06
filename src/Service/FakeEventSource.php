<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\EventSourceInterface;
use App\DTO\Event;
use App\Exception\SourceUnavailableException;

final class FakeEventSource implements EventSourceInterface
{
    /**
     * @param Event[] $events
     */
    public function __construct(
        private readonly string $name,
        private readonly array $events,
        private readonly bool $available = true,
    ) {
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return Event[]
     */
    public function fetchAfter(int $lastEventId): array
    {
        if (!$this->available) {
            throw new SourceUnavailableException(
                sprintf('Source "%s" is unavailable.', $this->name)
            );
        }

        return array_values(
            array_filter(
                $this->events,
                static fn (Event $event): bool => $event->id > $lastEventId
            )
        );
    }
}
