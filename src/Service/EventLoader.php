<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\EventLoaderInterface;
use App\Contract\EventSourceInterface;
use App\Contract\EventStorageInterface;
use App\Contract\LockManagerInterface;
use App\Contract\RateLimiterInterface;
use App\DTO\Event;
use App\Exception\SourceUnavailableException;
use Psr\Log\LoggerInterface;

final class EventLoader implements EventLoaderInterface
{
    /**
     * @param iterable<EventSourceInterface> $sources
     */
    public function __construct(
        private readonly iterable $sources,
        private readonly EventStorageInterface $storage,
        private readonly LockManagerInterface $lockManager,
        private readonly RateLimiterInterface $rateLimiter,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function run(): void
    {
        while (true) {
            $this->runOnce();
        }
    }

    public function runOnce(): void
    {
        foreach ($this->sources as $source) {
            $this->processSource($source);
        }
    }

    private function processSource(EventSourceInterface $source): void
    {
        $lockKey = $source->getName();

        if (!$this->lockManager->acquire($lockKey)) {
            return;
        }

        try {
            while (true) {
                $this->rateLimiter->wait($lockKey);

                $lastEventId = $this->storage->getLastEventId($source->getName());

                $events = $source->fetchAfter($lastEventId);

                if ($events === []) {
                    break;
                }

                $this->storage->save($events);

                $this->storage->updateLastEventId($source->getName(), $this->getHighestEventId($events));

                if (count($events) < 1000) {
                    break;
                }
            }
        } catch (SourceUnavailableException $exception) {
            $this->logger->warning(
                sprintf(
                    'Source "%s" is unavailable: %s',
                    $source->getName(),
                    $exception->getMessage()
                )
            );
        } finally {
            $this->lockManager->release($lockKey);
        }
    }

    /**
     * @param Event[] $events
     */
    private function getHighestEventId(array $events): int
    {
        $lastEvent = end($events);

        if (!$lastEvent instanceof Event) {
            throw new \RuntimeException('Event batch is empty.');
        }

        return $lastEvent->id;
    }
}
