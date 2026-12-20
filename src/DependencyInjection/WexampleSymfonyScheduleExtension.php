<?php

namespace Wexample\SymfonySchedule\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRetention\WexampleSymfonyRetentionBundle;
use Wexample\SymfonySchedule\Service\ScheduledRunRetentionPolicy;

class WexampleSymfonyScheduleExtension extends AbstractWexampleSymfonyExtension
{
    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $this->loadConfig(
            __DIR__,
            $container
        );

        // The rotation is symfony-retention's, when the application has it — asked of the kernel's bundles:
        // the container given here knows no other extension.
        if (! in_array(WexampleSymfonyRetentionBundle::class, $container->getParameter('kernel.bundles'), true)) {
            $container->removeDefinition(ScheduledRunRetentionPolicy::class);
        }
    }
}
