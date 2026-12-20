<?php

namespace Wexample\SymfonySchedule\Tests\Fixtures\App;

use Wexample\SymfonyRetention\WexampleSymfonyRetentionBundle;

/**
 * The fixture app with symfony-retention installed: the runs expire.
 */
class RetentionAppKernel extends AppKernel
{
    protected function getExtraBundles(): iterable
    {
        yield from parent::getExtraBundles();
        yield new WexampleSymfonyRetentionBundle();
    }
}
