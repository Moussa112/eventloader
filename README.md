# Event Loading Mechanism Design

## Overview

This project implements the core of an event loading system that collects events from multiple external sources and stores them in a centralized storage.

The system is designed with the following constraints:

- Multiple loader instances may run in parallel (multi-server environment)
- The same event must never be fetched more than once
- Each source must not be queried more than once every 200ms
- Event sources return events in batches (maximum 1000 per request)
- The loader runs continuously in a round-robin fashion

---

## Architecture

The system is built around a small set of interfaces to ensure loose coupling and testability.

```
EventLoader
├── EventSourceInterface
├── EventStorageInterface
├── LockManagerInterface
└── RateLimiterInterface
```

### Key idea

The EventLoader is responsible only for orchestration (symfony pun intended).

All infrastructure concerns are delegated to interfaces:

- Fetching events → EventSourceInterface
- Storing events → EventStorageInterface
- Concurrency control → LockManagerInterface
- Rate limiting → RateLimiterInterface

This follows the Dependency Inversion Principle (DIP) from SOLID.

---

## Design decisions

### 1. Separation of concerns

Each responsibility is isolated:

- EventLoader → orchestration only
- Storage → persistence + last processed ID tracking
- LockManager → prevents concurrent processing of the same source
- RateLimiter → enforces minimum delay between requests

---

### 2. Distributed execution safety

The system assumes multiple instances running across different servers.

To prevent conflicts:

- A distributed lock is used per source
- Each source is processed exclusively by one loader at a time

> Note: The provided implementation is in-memory for demonstration purposes.
> In production, this would typically be implemented using Redis, database locks, or another distributed coordination system.

---

### 3. Event deduplication strategy

Each source tracks a lastEventId.

Only events with id > lastEventId are fetched:

SELECT * FROM events WHERE id > ? ORDER BY id

This ensures:

- No duplicate fetching
- No duplicate processing

---

### 4. Batch processing strategy

Event sources return up to 1000 events per request.

The loader continues requesting until fewer than 1000 events are returned.

---

### 5. Rate limiting (200ms rule)

Each source must not be queried more than once every 200ms.

This is enforced via a RateLimiterInterface.

---

## Running the project

### Install dependencies
composer install

### Run the Symfony command
php bin/console app:load-events

⚠️ This runs in an infinite loop as required by the assignment.

---

## Running tests

### Run all tests
php bin/phpunit
