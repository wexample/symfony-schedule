<?php

namespace Wexample\SymfonySchedule\Helper;

use Symfony\Component\Scheduler\Messenger\ServiceCallMessage;

class ScheduleHelper
{
    /**
     * What a scheduled message does, the way `debug:scheduler` says it: its
     * class, or the service and method of a periodic task.
     */
    public static function describeMessage(object $message): string
    {
        if ($message instanceof ServiceCallMessage) {
            return sprintf('@%s::%s', $message->getServiceId(), $message->getMethod());
        }

        return $message::class;
    }
}
