<?php

namespace Wexample\SymfonySchedule\Service;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonySchedule\Entity\ScheduledRun;
use Wexample\SymfonySchedule\Enum\ScheduledRunStatus;

/**
 * Opens a run when the worker takes a scheduled message and closes it when the
 * message is handled or fails.
 *
 * Written through the connection rather than the entity manager: a run wraps
 * someone else's work, and the handler in between may clear or close the
 * manager — a run must neither depend on it nor flush what the handler left.
 */
class ScheduledRunService
{
    /** An error, an outcome is kept whole up to this length, which no column has to argue with. */
    private const int TEXT_MAX_LENGTH = 4000;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return string the run's id
     */
    public function start(
        MessageContext $context,
        string $label,
    ): string {
        $id = Uuid::v7();
        $metadata = $this->entityManager->getClassMetadata(ScheduledRun::class);
        $column = $metadata->getColumnName(...);

        $this->entityManager->getConnection()->insert(
            $metadata->getTableName(),
            [
                $column('id') => $id,
                $column('scheduleName') => $context->name,
                $column('taskId') => $context->id,
                $column('label') => mb_substr($label, 0, 255),
                $column('triggeredAt') => $context->triggeredAt->setTimezone(new DateTimeZone('UTC')),
                $column('startedAt') => $this->now(),
                $column('status') => ScheduledRunStatus::RUNNING->value,
            ],
            [
                $column('id') => UuidType::NAME,
                $column('triggeredAt') => Types::DATETIME_IMMUTABLE,
                $column('startedAt') => Types::DATETIME_IMMUTABLE,
            ]
        );

        return (string) $id;
    }

    /**
     * @param string|null $error   why it failed; it succeeded when null
     * @param string|null $outcome what it says it did
     */
    public function finish(
        string $runId,
        float $startedAt,
        ?string $error = null,
        ?string $outcome = null,
    ): void {
        $metadata = $this->entityManager->getClassMetadata(ScheduledRun::class);
        $column = $metadata->getColumnName(...);

        $this->entityManager->getConnection()->update(
            $metadata->getTableName(),
            [
                $column('finishedAt') => $this->now(),
                $column('durationMs') => (int) round((microtime(true) - $startedAt) * 1000),
                $column('status') => (null === $error ? ScheduledRunStatus::SUCCEEDED : ScheduledRunStatus::FAILED)->value,
                $column('error') => null === $error ? null : mb_substr($error, 0, self::TEXT_MAX_LENGTH),
                $column('outcome') => null === $outcome ? null : mb_substr($outcome, 0, self::TEXT_MAX_LENGTH),
            ],
            [$column('id') => $runId],
            [
                $column('finishedAt') => Types::DATETIME_IMMUTABLE,
                $column('id') => UuidType::NAME,
            ]
        );
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
