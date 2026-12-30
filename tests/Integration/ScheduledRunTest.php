<?php

namespace Wexample\SymfonySchedule\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Symfony\Component\Scheduler\Trigger\PeriodicalTrigger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Wexample\SymfonySchedule\Class\ScheduledTask;
use Wexample\SymfonySchedule\Enum\ScheduledRunStatus;
use Wexample\SymfonySchedule\Repository\ScheduledRunRepository;
use Wexample\SymfonySchedule\Service\ScheduledRunRetentionPolicy;
use Wexample\SymfonySchedule\Service\ScheduleRegistry;
use Wexample\SymfonySchedule\Tests\Fixtures\App\Message\NightlyImportMessage;

/**
 * The fixture's one task, the nightly import, run through the worker's events
 * the way the Scheduler's worker would.
 */
class ScheduledRunTest extends KernelTestCase
{
    private EventDispatcherInterface $dispatcher;

    private ScheduledRunRepository $runs;

    private ScheduledTask $task;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $this->dispatcher = self::getContainer()->get('event_dispatcher');
        $this->runs = self::getContainer()->get('test.scheduled_run_repository');
        $this->task = array_values(array_filter(
            $this->registry()->getTasks(),
            static fn (ScheduledTask $task) => 'fixture' === $task->scheduleName
        ))[0];
    }

    public function testTheTasksOfEverySchedulesAreListedWithTheirNextRun(): void
    {
        $this->assertSame('fixture', $this->task->scheduleName);
        $this->assertSame(NightlyImportMessage::class, $this->task->label);
        $this->assertSame('every 1 day', $this->task->trigger);
        $this->assertNotNull($this->task->nextRunAt);
        $this->assertNull($this->task->lastRun);
    }

    public function testAHandledRunIsKeptAsSucceededWithItsDuration(): void
    {
        $envelope = $this->receive();
        $this->dispatcher->dispatch(new WorkerMessageHandledEvent($envelope, 'scheduler_fixture'));

        $run = $this->registry()->getTasks()[$this->task->getKey()]->lastRun;

        $this->assertSame(ScheduledRunStatus::SUCCEEDED, $run->getStatus());
        $this->assertNotNull($run->getFinishedAt());
        $this->assertGreaterThanOrEqual(0, $run->getDurationMs());
        $this->assertNull($run->getError());
        $this->assertNull($run->getOutcome());
    }

    /**
     * @return iterable<string, array{mixed, string|null}> what the task answered, what is kept of it
     */
    public static function provideAnswers(): iterable
    {
        yield 'a text' => ['12 reports, 36 values', '12 reports, 36 values'];
        yield 'an empty one' => ['', null];
        yield 'something else' => [['reports' => 12], null];
    }

    #[DataProvider('provideAnswers')]
    public function testATaskThatAnswersATextSaysByItWhatItDid(
        mixed $answer,
        ?string $expected,
    ): void {
        $envelope = $this->receive()->with(new HandledStamp($answer, 'the nightly import'));
        $this->dispatcher->dispatch(new WorkerMessageHandledEvent($envelope, 'scheduler_fixture'));

        // What the worker wrote through the connection, read again.
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $this->assertSame($expected, $this->runs->findRecent(1)[0]->getOutcome());
    }

    public function testAFailedRunKeepsWhatTheHandlerThrew(): void
    {
        $envelope = $this->receive();
        $this->dispatcher->dispatch(new WorkerMessageFailedEvent(
            $envelope,
            'scheduler_fixture',
            new HandlerFailedException($envelope, [new RuntimeException('Feed unreachable.')])
        ));

        $run = $this->runs->findRecent(1)[0];

        $this->assertSame(ScheduledRunStatus::FAILED, $run->getStatus());
        $this->assertSame(RuntimeException::class.': Feed unreachable.', $run->getError());
    }

    public function testARunIsDatedAtTheInstantItRanWhereverTheServerStands(): void
    {
        $now = time();
        $envelope = $this->receive();
        $this->dispatcher->dispatch(new WorkerMessageHandledEvent($envelope, 'scheduler_fixture'));

        // Read again as a server east of UTC reads it.
        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $own = date_default_timezone_get();
        date_default_timezone_set('Pacific/Kiritimati');

        try {
            $run = $this->runs->findRecent(1)[0];
        } finally {
            date_default_timezone_set($own);
        }

        foreach ([$run->getTriggeredAt(), $run->getStartedAt(), $run->getFinishedAt()] as $date) {
            $this->assertEqualsWithDelta($now, $date->getTimestamp(), 60);
        }
    }

    public function testWithoutSymfonyRetentionTheApplicationBuildsAndTheRunsAreKept(): void
    {
        $this->assertFalse(self::getContainer()->has(ScheduledRunRetentionPolicy::class));
    }

    public function testAMessageTheSchedulerDidNotSendIsNotARun(): void
    {
        $this->dispatcher->dispatch(new WorkerMessageReceivedEvent(new Envelope(new NightlyImportMessage()), 'async'));

        $this->assertSame([], $this->runs->findRecent(10));
    }

    /**
     * The worker taking the task's message: a run opens, still running.
     */
    private function receive(): Envelope
    {
        $context = new MessageContext('fixture', $this->task->id, new PeriodicalTrigger('1 day'), new DateTimeImmutable());
        $event = new WorkerMessageReceivedEvent(
            new Envelope(new NightlyImportMessage(), [new ScheduledStamp($context)]),
            'scheduler_fixture'
        );
        $this->dispatcher->dispatch($event);

        $this->assertSame(ScheduledRunStatus::RUNNING, $this->runs->findRecent(1)[0]->getStatus());

        return $event->getEnvelope();
    }

    private function registry(): ScheduleRegistry
    {
        return self::getContainer()->get('test.schedule_registry');
    }
}
