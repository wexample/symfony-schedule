<?php

namespace Wexample\SymfonySchedule\Enum;

/**
 * Where a run stands: still in the worker, or over one way or the other.
 */
enum ScheduledRunStatus: string
{
    case RUNNING = 'running';

    case SUCCEEDED = 'succeeded';

    case FAILED = 'failed';
}
