<?php

namespace Wexample\SymfonySchedule\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyRetention\Service\RetentionRunner;
use Wexample\SymfonySchedule\Entity\ScheduledRun;
use Wexample\SymfonySchedule\Enum\ScheduledRunStatus;
use Wexample\SymfonySchedule\Repository\ScheduledRunRepository;
use Wexample\SymfonySchedule\Service\ScheduledRunRetentionPolicy;
use Wexample\SymfonySchedule\Tests\Fixtures\App\RetentionAppKernel;

/**
 * With symfony-retention in the application, the runs are one of its policies.
 */
class ScheduledRunRetentionTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return RetentionAppKernel::class;
    }

    public function testARunExpiresAMonthAfterItStartedUnlessItIsStillRunning(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->insertRun($entityManager, 'old and done', '-40 days', ScheduledRunStatus::SUCCEEDED);
        $this->insertRun($entityManager, 'old and failed', '-31 days', ScheduledRunStatus::FAILED);
        $this->insertRun($entityManager, 'old, never ended', '-40 days', ScheduledRunStatus::RUNNING);
        $this->insertRun($entityManager, 'recent', '-2 days', ScheduledRunStatus::SUCCEEDED);

        $result = self::getContainer()->get(RetentionRunner::class)->apply(ScheduledRunRetentionPolicy::KEY);

        $this->assertSame(2, $result->expired);
        $this->assertSame(30, $result->retention->d);
        $this->assertEqualsCanonicalizing(
            ['old, never ended', 'recent'],
            array_map(static fn (ScheduledRun $run): string => $run->getLabel(), self::getContainer()->get(ScheduledRunRepository::class)->findRecent(10))
        );
    }

    private function insertRun(
        EntityManagerInterface $entityManager,
        string $label,
        string $when,
        ScheduledRunStatus $status
    ): void {
        $metadata = $entityManager->getClassMetadata(ScheduledRun::class);
        $column = $metadata->getColumnName(...);
        $at = new DateTimeImmutable($when, new DateTimeZone('UTC'));

        $entityManager->getConnection()->insert(
            $metadata->getTableName(),
            [
                $column('id') => Uuid::v7(),
                $column('scheduleName') => 'fixture',
                $column('taskId') => 'task',
                $column('label') => $label,
                $column('triggeredAt') => $at,
                $column('startedAt') => $at,
                $column('status') => $status->value,
            ],
            [
                $column('id') => UuidType::NAME,
                $column('triggeredAt') => Types::DATETIME_IMMUTABLE,
                $column('startedAt') => Types::DATETIME_IMMUTABLE,
            ]
        );
    }
}
