<?php

namespace Wexample\SymfonySchedule\Class;

use DateTimeImmutable;
use Wexample\SymfonySchedule\Entity\ScheduledRun;

/**
 * One recurring task as it stands: what it is, when it runs next, how its last
 * run went.
 */
final readonly class ScheduledTask
{
    public function __construct(
        public string $scheduleName,
        public string $id,
        public string $label,
        public string $trigger,
        public ?DateTimeImmutable $nextRunAt,
        public ?ScheduledRun $lastRun,
    ) {
    }

    public function getKey(): string
    {
        return $this->scheduleName.':'.$this->id;
    }
}
