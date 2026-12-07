<?php

namespace Wexample\SymfonySchedule\Helper;

use Symfony\Component\Scheduler\Messenger\ServiceCallMessage;

class ScheduleHelper
{
    /**
     * What a scheduled message does, the way `debug:scheduler` says it: its
     * class, or the service and method of a periodic task — the service
     * alone for an invokable one, a task of its own.
     */
    public static function describeMessage(object $message): string
    {
        if ($message instanceof ServiceCallMessage) {
            return '__invoke' === $message->getMethod()
                ? sprintf('@%s', $message->getServiceId())
                : sprintf('@%s::%s', $message->getServiceId(), $message->getMethod());
        }

        return $message::class;
    }
}
