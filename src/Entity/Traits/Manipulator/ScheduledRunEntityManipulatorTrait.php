<?php

namespace Wexample\SymfonySchedule\Entity\Traits\Manipulator;

use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;
use Wexample\SymfonySchedule\Entity\ScheduledRun;

trait ScheduledRunEntityManipulatorTrait
{
    use EntityManipulatorTrait;

    public static function getEntityClassName(): string
    {
        return ScheduledRun::class;
    }
}
