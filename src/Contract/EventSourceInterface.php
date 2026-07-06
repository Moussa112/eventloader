<?php

declare(strict_types=1);

namespace App\Contract;

use App\DTO\Event;

interface EventSourceInterface
{
    public function getName(): string;

    /**
     * Returns all events with an ID greater than $lastEventId.
     *
     * @return Event[]
     */
    public function fetchAfter(int $lastEventId): array;
}
