<?php

namespace Wexample\SymfonySchedule\Service;

use DateInterval;
use DateTimeImmutable;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;
use Wexample\SymfonySchedule\Repository\ScheduledRunRepository;

/**
 * The runs expire: a task run every few minutes writes hundreds a day. A month
 * by default; the application says otherwise under
 * `wexample_symfony_retention.policies`.
 *
 * A policy of symfony-retention, when the application has it: without it the
 * runs are kept for good.
 */
class ScheduledRunRetentionPolicy implements RetentionPolicyInterface
{
    public const string KEY = 'schedule_runs';

    public const string RETENTION = 'P30D';

    public function __construct(
        private readonly ScheduledRunRepository $runs,
    ) {
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Runs of the scheduled tasks';
    }

    public function getRetention(): DateInterval
    {
        return new DateInterval(self::RETENTION);
    }

    public function apply(DateTimeImmutable $before): int
    {
        return $this->runs->deleteBefore($before);
    }
}
