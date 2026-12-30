<?php

namespace Wexample\SymfonySchedule\Entity;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonySchedule\Enum\ScheduledRunStatus;
use Wexample\SymfonySchedule\Repository\ScheduledRunRepository;

/**
 * One run of a recurring task, as the worker went through it. Written by
 * ScheduledRunSubscriber when the worker takes the message, completed when it
 * is handled or fails; read back by ScheduleRegistry.
 *
 * A task is known by the schedule it belongs to and the id the Scheduler gives
 * its recurring message — stable for as long as its trigger and its message
 * stay the same.
 */
#[ORM\Entity(repositoryClass: ScheduledRunRepository::class)]
#[ORM\Table(name: 'schedule_run')]
#[ORM\Index(name: 'schedule_run_task', columns: ['schedule_name', 'task_id', 'started_at'])]
class ScheduledRun extends AbstractEntity
{
    #[ORM\Column(name: 'schedule_name', type: Types::STRING, length: 64)]
    private string $scheduleName;

    #[ORM\Column(name: 'task_id', type: Types::STRING, length: 64)]
    private string $taskId;

    /**
     * What ran, as the Scheduler describes it: the message class, or the
     * service and method of a periodic task.
     */
    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $label;

    /**
     * UTC; when the Scheduler meant it to run, which a late worker makes earlier
     * than startedAt.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $triggeredAt;

    /**
     * UTC.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private DateTimeImmutable $startedAt;

    /**
     * UTC; null while it runs.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $finishedAt = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $durationMs = null;

    #[ORM\Column(type: Types::STRING, length: 16, enumType: ScheduledRunStatus::class)]
    private ScheduledRunStatus $status;

    /**
     * Why it failed, when it did.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $error = null;

    /**
     * What it did, for a task that answers a text: what an import brought.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $outcome = null;

    public function getScheduleName(): string
    {
        return $this->scheduleName;
    }

    public function getTaskId(): string
    {
        return $this->taskId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getTriggeredAt(): DateTimeImmutable
    {
        return self::inUtc($this->triggeredAt);
    }

    public function getStartedAt(): DateTimeImmutable
    {
        return self::inUtc($this->startedAt);
    }

    public function getFinishedAt(): ?DateTimeImmutable
    {
        return null === $this->finishedAt ? null : self::inUtc($this->finishedAt);
    }

    public function getDurationMs(): ?int
    {
        return $this->durationMs;
    }

    public function getStatus(): ScheduledRunStatus
    {
        return $this->status;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function getOutcome(): ?string
    {
        return $this->outcome;
    }

    /**
     * Written in UTC, read back by Doctrine in the server's own zone: the same
     * wall time, said in UTC again.
     */
    private static function inUtc(DateTimeImmutable $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date->format('Y-m-d H:i:s.u'), new DateTimeZone('UTC'));
    }
}
