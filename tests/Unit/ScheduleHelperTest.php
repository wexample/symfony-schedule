<?php

namespace Wexample\SymfonySchedule\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Messenger\ServiceCallMessage;
use Wexample\SymfonySchedule\Helper\ScheduleHelper;

class ScheduleHelperTest extends TestCase
{
    public function testAMessageIsDescribedByItsClass(): void
    {
        $this->assertSame(\stdClass::class, ScheduleHelper::describeMessage(new \stdClass()));
    }

    public function testAPeriodicTaskIsItsServiceAndMethodAnInvokableOneItsServiceAlone(): void
    {
        $this->assertSame('@App\Service\Feeds::refreshAll', ScheduleHelper::describeMessage(new ServiceCallMessage('App\Service\Feeds', 'refreshAll')));
        $this->assertSame('@App\Task\RecordPortfolioTask', ScheduleHelper::describeMessage(new ServiceCallMessage('App\Task\RecordPortfolioTask')));
    }
}
