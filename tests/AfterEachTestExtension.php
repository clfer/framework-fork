<?php

declare(strict_types=1);

namespace Illuminate\Tests;

use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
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

            // Experiment: a copy of Testbench's application folder for each worker, set again after each test
            // because some tests unset it.
            if (getenv('PRIVATE_APP') === '1') {
                $shared = dirname(__DIR__).'/vendor/orchestra/testbench-core/laravel';
                $private = $shared.'-worker-'.$id;

                if (! is_dir($private)) {
                    exec('cp -a '.escapeshellarg($shared).' '.escapeshellarg($private));
                }

                $_ENV['APP_BASE_PATH'] = $private;

                $facade->registerSubscriber(new class($private) implements FinishedSubscriber
                {
                    public function __construct(private string $path)
                    {
                    }

                    public function notify(Finished $event): void
                    {
                        $_ENV['APP_BASE_PATH'] = $this->path;
                    }
                });
            }
        }

        $facade->registerSubscriber(new AfterEachTestSubscriber);
    }

    public function shutdownChildProcess(): void
    {
    }
}
