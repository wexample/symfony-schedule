<?php

namespace Wexample\SymfonySchedule\Class;

use Symfony\Component\Messenger\Stamp\StampInterface;

/**
 * Put on a scheduled message as the worker takes it: the run it opened, and the
 * moment it started, which the run's duration is measured from.
 */
final readonly class ScheduledRunStamp implements StampInterface
{
    public function __construct(
        public string $runId,
        public float $startedAt,
    ) {
    }
}
