<?php

namespace Wexample\SymfonySchedule;

use Wexample\SymfonyHelpers\Class\AbstractBundle;

/**
 * What the Symfony Scheduler runs, made visible. The Scheduler stays the engine
 * — it decides when a task is due and its worker runs it —; this bundle lists
 * the recurring tasks of every schedule with their next run, and keeps each run
 * it sees go through the worker: when it started, how long it took, how it ended.
 */
class WexampleSymfonyScheduleBundle extends AbstractBundle
{
}
