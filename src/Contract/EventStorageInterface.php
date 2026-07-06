<?php

declare(strict_types=1);

namespace App\Contract;

use App\DTO\Event;

interface EventStorageInterface
{
    /**
     * @param Event[] $events
     */
    public function save(array $events): void;

    public function getLastEventId(string $source): int;

    public function updateLastEventId(string $source, int $lastEventId): void;
}
