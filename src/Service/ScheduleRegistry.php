<?php

namespace Wexample\SymfonySchedule\Service;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Trigger\StaticMessageProvider;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Wexample\SymfonySchedule\Class\ScheduledTask;
use Wexample\SymfonySchedule\Helper\ScheduleHelper;
use Wexample\SymfonySchedule\Repository\ScheduledRunRepository;

/**
 * Every recurring task of every schedule the application declares — its own
 * `#[AsSchedule]` providers and the `default` one gathering the periodic tasks
 * of the bundles — read from the Scheduler itself, the way `debug:scheduler`
 * reads them, and joined to its last run.
 */
class ScheduleRegistry
{
    public function __construct(
        #[AutowireLocator('scheduler.schedule_provider', indexAttribute: 'name')]
        private readonly ServiceProviderInterface $schedules,
        private readonly ScheduledRunRepository $runs,
    ) {
    }

    /**
     * @return array<string, ScheduledTask> by `<schedule>:<task id>`, schedule by schedule, in declaration order
     */
    public function getTasks(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $lastRuns = $this->runs->findLastPerTask();
        $tasks = [];

        foreach (array_keys($this->schedules->getProvidedServices()) as $name) {
            /** @var ScheduleProviderInterface $provider */
            $provider = $this->schedules->get($name);

            foreach ($provider->getSchedule()->getRecurringMessages() as $recurring) {
                $task = new ScheduledTask(
                    $name,
                    $recurring->getId(),
                    $this->describe($name, $recurring),
                    (string) $recurring->getTrigger(),
                    $recurring->getTrigger()->getNextRunDate($now),
                    $lastRuns[$name.':'.$recurring->getId()] ?? null,
                );

                $tasks[$task->getKey()] = $task;
            }
        }

        return $tasks;
    }

    /**
     * What a task does, said the way its runs say it (ScheduleHelper): a fixed
     * message is described from the message itself; any other provider the
     * way `debug:scheduler` describes it, since asking it for its messages
     * could run it.
     */
    private function describe(
        string $scheduleName,
        RecurringMessage $recurring,
    ): string {
        $provider = $recurring->getProvider();

        if ($provider instanceof StaticMessageProvider) {
            $context = new MessageContext($scheduleName, $recurring->getId(), $recurring->getTrigger(), new DateTimeImmutable());

            foreach ($provider->getMessages($context) as $message) {
                return ScheduleHelper::describeMessage($message);
            }
        }

        return $provider instanceof \Stringable ? (string) $provider : $provider->getId();
    }
}
