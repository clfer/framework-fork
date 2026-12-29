<?php

declare(strict_types=1);

namespace Illuminate\Tests;

use PHPUnit\Runner\Extension\ChildProcessExtension;
use PHPUnit\Runner\Extension\ChildProcessFacade;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

final class AfterEachTestExtension implements ChildProcessExtension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $facade->registerSubscriberForEventsOfThisProcess(new AfterEachTestSubscriber);
    }

    public function bootstrapChildProcess(Configuration $configuration, ChildProcessFacade $facade, ParameterCollection $parameters): void
    {
        // Laravel separates fake storage folders by TEST_TOKEN, which only ParaTest sets.
        if (($id = getenv('PHPUNIT_WORKER_ID')) !== false) {
            $_SERVER['TEST_TOKEN'] = $id;
        }

        $facade->registerSubscriber(new AfterEachTestSubscriber);
    }

    public function shutdownChildProcess(): void
    {
    }
}
