<?php

namespace Wexample\SymfonySchedule\Tests\Fixtures\App;

use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Wexample\SymfonySchedule\Tests\Fixtures\App\Message\NightlyImportMessage;

/**
 * One task: the nightly import, every day.
 */
#[AsSchedule('fixture')]
final class FixtureSchedule implements ScheduleProviderInterface
{
    public function getSchedule(): Schedule
    {
        return (new Schedule())->add(RecurringMessage::every('1 day', new NightlyImportMessage()));
    }
}
