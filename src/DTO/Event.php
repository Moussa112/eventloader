<?php

namespace App\DTO;

final readonly class Event
{
    public function __construct(
        public int $id,
        public string $source,
        public array $payload,
    ) {
    }
}
