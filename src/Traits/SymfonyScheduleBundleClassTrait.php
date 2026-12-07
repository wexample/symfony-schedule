<?php

namespace Wexample\SymfonySchedule\Traits;

use Wexample\SymfonyHelpers\Traits\BundleClassTrait;
use Wexample\SymfonySchedule\WexampleSymfonyScheduleBundle;

trait SymfonyScheduleBundleClassTrait
{
    use BundleClassTrait;

    public static function getBundleClassName(): string
    {
        return WexampleSymfonyScheduleBundle::class;
    }
}
