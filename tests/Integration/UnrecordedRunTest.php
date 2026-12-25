<?php

namespace Wexample\SymfonySchedule\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Symfony\Component\Scheduler\Trigger\PeriodicalTrigger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Wexample\SymfonySchedule\Class\ScheduledRunStamp;
use Wexample\SymfonySchedule\Tests\Fixtures\App\Message\NightlyImportMessage;

/**
 * A run is the record of a task, written around it: when the database refuses
 * the record, the task runs all the same, and nothing leaves the worker's
 * events.
 */
class UnrecordedRunTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private EventDispatcherInterface $dispatcher;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->dispatcher = self::getContainer()->get('event_dispatcher');
    }

    public function testARunThatCannotBeOpenedDoesNotKeepItsTaskFromRunning(): void
    {
        // As during a deployment, before the migration: no table to write the run in.
        $this->dropRuns();

        $envelope = $this->receive();
        $this->dispatcher->dispatch(new WorkerMessageHandledEvent($envelope, 'scheduler_fixture'));

        $this->assertNull($envelope->last(ScheduledRunStamp::class), 'No run was opened: none is to be closed.');
    }

    public function testARunThatCannotBeClosedDoesNotFailItsTask(): void
    {
        $envelope = $this->receive();
        $this->dropRuns();

        $this->dispatcher->dispatch(new WorkerMessageHandledEvent($envelope, 'scheduler_fixture'));

        $this->assertNotNull($envelope->last(ScheduledRunStamp::class), 'The run was opened before its table went.');
    }

    /**
     * The worker taking the nightly import, as the Scheduler sends it.
     */
    private function receive(): Envelope
    {
        $context = new MessageContext('fixture', 'nightly-import', new PeriodicalTrigger('1 day'), new DateTimeImmutable());
        $event = new WorkerMessageReceivedEvent(
            new Envelope(new NightlyImportMessage(), [new ScheduledStamp($context)]),
            'scheduler_fixture'
        );
        $this->dispatcher->dispatch($event);

        return $event->getEnvelope();
    }

    /**
     * The runs' table gone: whatever is written of a run from now on fails.
     */
    private function dropRuns(): void
    {
        $this->entityManager->getConnection()->executeStatement('DROP TABLE schedule_run');
    }
}
