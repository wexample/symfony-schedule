<?php

namespace Wexample\SymfonySchedule\EventSubscriber;

use Doctrine\DBAL\Exception as DbalException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Throwable;
use Wexample\SymfonySchedule\Class\ScheduledRunStamp;
use Wexample\SymfonySchedule\Helper\ScheduleHelper;
use Wexample\SymfonySchedule\Service\ScheduledRunService;

/**
 * Every message the Scheduler hands the worker carries a ScheduledStamp: that is
 * what tells a run from any other message. The run opens as the worker takes
 * it, and closes when it is handled or fails — nothing for a task to call. One
 * that answers a text says by it what it did.
 */
class ScheduledRunSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ScheduledRunService $runs,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            WorkerMessageReceivedEvent::class => 'onReceived',
            WorkerMessageHandledEvent::class => 'onHandled',
            WorkerMessageFailedEvent::class => 'onFailed',
        ];
    }

    public function onReceived(WorkerMessageReceivedEvent $event): void
    {
        $scheduled = $event->getEnvelope()->last(ScheduledStamp::class);

        if (! $scheduled instanceof ScheduledStamp) {
            return;
        }

        $startedAt = microtime(true);
        $label = ScheduleHelper::describeMessage($event->getEnvelope()->getMessage());

        try {
            $runId = $this->runs->start($scheduled->messageContext, $label);
        } catch (DbalException $exception) {
            // The database failing here — a connection dropped while the
            // worker idled, a table not migrated yet — must not keep the task
            // from running: it runs unrecorded, and the log says why.
            $this->logger?->error('The run of {task} could not be recorded: {reason}', [
                'task' => $label,
                'reason' => $exception->getMessage(),
            ]);

            return;
        }

        $event->addStamps(new ScheduledRunStamp($runId, $startedAt));
    }

    public function onHandled(WorkerMessageHandledEvent $event): void
    {
        $answer = $event->getEnvelope()->last(HandledStamp::class)?->getResult();

        $this->finish($event->getEnvelope(), outcome: is_string($answer) && '' !== $answer ? $answer : null);
    }

    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $this->finish($event->getEnvelope(), $event->getThrowable());
    }

    private function finish(
        Envelope $envelope,
        ?Throwable $throwable = null,
        ?string $outcome = null,
    ): void {
        $stamp = $envelope->last(ScheduledRunStamp::class);

        if (! $stamp instanceof ScheduledRunStamp) {
            return;
        }

        // What the handler threw, rather than the messenger's wrapper around it.
        if ($throwable instanceof HandlerFailedException && $wrapped = $throwable->getWrappedExceptions()) {
            $throwable = reset($wrapped);
        }

        try {
            $this->runs->finish(
                $stamp->runId,
                $stamp->startedAt,
                $throwable ? $throwable::class.': '.$throwable->getMessage() : null,
                $outcome
            );
        } catch (DbalException $exception) {
            // The task is over, whatever became of it: only its record fails.
            $this->logger?->error('The end of the run {run} could not be recorded: {reason}', [
                'run' => $stamp->runId,
                'reason' => $exception->getMessage(),
            ]);
        }
    }
}
