<?php

namespace Wexample\SymfonySchedule\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Throwable;
use Wexample\SymfonySchedule\Class\ScheduledRunStamp;
use Wexample\SymfonySchedule\Helper\ScheduleHelper;
use Wexample\SymfonySchedule\Service\ScheduledRunService;

/**
 * Every message the Scheduler hands the worker carries a ScheduledStamp: that is
 * what tells a run from any other message. The run opens as the worker takes
 * it, and closes when it is handled or fails — nothing for a task to call.
 */
class ScheduledRunSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ScheduledRunService $runs,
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
        $runId = $this->runs->start(
            $scheduled->messageContext,
            ScheduleHelper::describeMessage($event->getEnvelope()->getMessage())
        );

        $event->addStamps(new ScheduledRunStamp($runId, $startedAt));
    }

    public function onHandled(WorkerMessageHandledEvent $event): void
    {
        $this->finish($event->getEnvelope());
    }

    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $this->finish($event->getEnvelope(), $event->getThrowable());
    }

    private function finish(
        Envelope $envelope,
        ?Throwable $throwable = null,
    ): void {
        $stamp = $envelope->last(ScheduledRunStamp::class);

        if (! $stamp instanceof ScheduledRunStamp) {
            return;
        }

        // What the handler threw, rather than the messenger's wrapper around it.
        if ($throwable instanceof HandlerFailedException && $wrapped = $throwable->getWrappedExceptions()) {
            $throwable = reset($wrapped);
        }

        $this->runs->finish(
            $stamp->runId,
            $stamp->startedAt,
            $throwable ? $throwable::class.': '.$throwable->getMessage() : null
        );
    }
}
