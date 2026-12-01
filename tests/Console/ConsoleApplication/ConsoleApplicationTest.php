<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\ConsoleApplication;

use Entropy\Console\ConsoleApplication;
use Entropy\Console\Enum\ExitCode;
use Entropy\Console\Exception\InvalidCommandException;
use Entropy\Container\Container;
use PHPUnit\Framework\TestCase;

final class ConsoleApplicationTest extends TestCase
{
    public function testProvideAtLeastOneCommand(): void
    {
        $container = new Container();

        // no command found
        $this->expectException(InvalidCommandException::class);
        $container->make(ConsoleApplication::class);
    }

    /**
     * @doesNotPerformAssertions
     */
    public function testValidCommandRegistry(): void
    {
        $container = new Container();

        // load command service from this directory
        $container->autodiscover(__DIR__ . '/Fixture/');
        $container->make(ConsoleApplication::class);
    }

    public function testUnknownOptionIsHandledGracefully(): void
    {
        $container = new Container();
        $container->autodiscover(__DIR__ . '/Fixture/');

        $consoleApplication = $container->make(ConsoleApplication::class);

        // an unknown option must not bubble up as an uncaught exception
        $exitCode = $consoleApplication->run(['entropy', 'test-me', 'some-path', '--unknown']);
        $this->assertSame(ExitCode::ERROR, $exitCode);
    }

    public function testVersion(): void
    {
        $container = new Container();
        $container->autodiscover(__DIR__ . '/Fixture/');

        $consoleApplication = $container->make(ConsoleApplication::class);
        $consoleApplication->setVersion('Entropy 1.0');

        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', '--version']));
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', '-V']));
    }

    public function testHelpAndListTokens(): void
    {
        $container = new Container();
        $container->autodiscover(__DIR__ . '/Fixture/');

        $consoleApplication = $container->make(ConsoleApplication::class);

        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'help']));
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'list']));
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'help', 'test-me']));
    }

    public function testHelpTokenIsNotSwallowedByDefaultCommand(): void
    {
        $container = new Container();
        $container->autodiscover(__DIR__ . '/../CommandRegistry/Fixture/');

        $consoleApplication = $container->make(ConsoleApplication::class);

        // default command takes no arguments, so a swallowed token would fail
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'help']));

        // "list" must not fuzzy-match the "list-checkers" command
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'list']));
    }

    public function testOwnListCommandWins(): void
    {
        $container = new Container();
        $container->autodiscover(__DIR__ . '/FixtureWithListCommand/');

        $consoleApplication = $container->make(ConsoleApplication::class);

        $this->assertSame(ExitCode::ERROR, $consoleApplication->run(['entropy', 'list']));
        $this->assertSame(ExitCode::SUCCESS, $consoleApplication->run(['entropy', 'help']));
    }
}
