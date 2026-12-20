<?php

namespace Wexample\SymfonySchedule\Repository;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonySchedule\Entity\ScheduledRun;
use Wexample\SymfonySchedule\Entity\Traits\Manipulator\ScheduledRunEntityManipulatorTrait;
use Wexample\SymfonySchedule\Enum\ScheduledRunStatus;

/**
 * Runs are written by ScheduledRunService, through the connection: a run is
 * recorded around someone else's work, inside a worker whose entity manager
 * belongs to the handler. What reads them is here.
 *
 * @method ScheduledRun|null find($id, $lockMode = null, $lockVersion = null)
 */
class ScheduledRunRepository extends AbstractRepository
{
    use ScheduledRunEntityManipulatorTrait;

    /**
     * The last run of each task, keyed `<schedule>:<task id>`.
     *
     * @return array<string, ScheduledRun>
     */
    public function findLastPerTask(): array
    {
        $runs = [];

        // Read through the (schedule, task, start) index: one row a task.
        $last = $this->createQueryBuilder('run')
            ->where('run.startedAt = (SELECT MAX(other.startedAt) FROM '.ScheduledRun::class.' other WHERE other.scheduleName = run.scheduleName AND other.taskId = run.taskId)')
            ->getQuery()
            ->getResult();

        foreach ($last as $run) {
            $runs[$run->getScheduleName().':'.$run->getTaskId()] = $run;
        }

        return $runs;
    }

    /**
     * The latest runs, of every task or of one, the last started first.
     *
     * @return list<ScheduledRun>
     */
    public function findRecent(
        int $limit,
        ?string $scheduleName = null,
        ?string $taskId = null,
    ): array {
        $builder = $this->createQueryBuilder('run')
            ->orderBy('run.startedAt', 'DESC')
            ->setMaxResults($limit);

        if (null !== $scheduleName) {
            $builder->andWhere('run.scheduleName = :schedule')->setParameter('schedule', $scheduleName);
        }

        if (null !== $taskId) {
            $builder->andWhere('run.taskId = :task')->setParameter('task', $taskId);
        }

        return $builder->getQuery()->getResult();
    }

    /**
     * @return int the runs deleted, those still running left alone: one started long ago and not ended is news
     */
    public function deleteBefore(DateTimeImmutable $date): int
    {
        $metadata = $this->getClassMetadata();
        $column = $metadata->getColumnName(...);

        return (int) $this->getEntityManager()->getConnection()->executeStatement(
            'DELETE FROM '.$metadata->getTableName()
            .' WHERE '.$column('startedAt').' < :date AND '.$column('status').' <> :running',
            ['date' => $date->setTimezone(new DateTimeZone('UTC')), 'running' => ScheduledRunStatus::RUNNING->value],
            ['date' => Types::DATETIME_IMMUTABLE]
        );
    }
}
