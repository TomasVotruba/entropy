<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\CommandRegistry;

use Entropy\Console\CommandRegistry;
use Entropy\Console\Contract\CommandInterface;
use Entropy\Console\Exception\InvalidCommandException;
use Entropy\Tests\Console\CommandRegistry\Fixture\AliasedFixtureCommand;
use Entropy\Tests\Console\CommandRegistry\Fixture\DefaultFixtureCommand;
use Entropy\Tests\Console\CommandRegistry\Fixture\HiddenFixtureCommand;
use Entropy\Tests\Console\CommandRegistry\Fixture\RegularFixtureCommand;
use PHPUnit\Framework\TestCase;

final class CommandRegistryTest extends TestCase
{
    private CommandRegistry $commandRegistry;

    protected function setUp(): void
    {
        $this->commandRegistry = new CommandRegistry([
            new DefaultFixtureCommand(),
            new HiddenFixtureCommand(),
            new RegularFixtureCommand(),
        ]);
    }

    public function testGetDefaultReturnsDefaultCommand(): void
    {
        $defaultCommand = $this->commandRegistry->getDefault();

        $this->assertInstanceOf(DefaultFixtureCommand::class, $defaultCommand);
    }

    public function testGetVisibleExcludesHiddenCommands(): void
    {
        $visibleCommands = $this->commandRegistry->getVisible();

        $this->assertCount(2, $visibleCommands);

        $visibleNames = array_map(
            static fn (CommandInterface $command): string => $command->getName(),
            $visibleCommands
        );
        $this->assertContains('check', $visibleNames);
        $this->assertContains('list-checkers', $visibleNames);
        $this->assertNotContains('worker', $visibleNames);
    }

    public function testAllKeepsHiddenCommands(): void
    {
        $this->assertCount(3, $this->commandRegistry->all());
    }

    public function testAliasResolvesToCommand(): void
    {
        $commandRegistry = new CommandRegistry([new AliasedFixtureCommand(), new RegularFixtureCommand()]);

        $this->assertTrue($commandRegistry->has('p'));
        $this->assertInstanceOf(AliasedFixtureCommand::class, $commandRegistry->get('p'));
        $this->assertInstanceOf(AliasedFixtureCommand::class, $commandRegistry->get('process'));
    }

    public function testAliasClashingWithCommandNameThrows(): void
    {
        $clashingCommand = new class() implements CommandInterface {
            public function getName(): string
            {
                return 'p';
            }

            public function getDescription(): string
            {
                return 'Clashes with the "p" alias';
            }

            public function run(): int
            {
                return 0;
            }
        };

        $this->expectException(InvalidCommandException::class);
        $this->expectExceptionMessage('Duplicate command commandName: "p"');

        new CommandRegistry([$clashingCommand, new AliasedFixtureCommand()]);
    }

    public function testDefaultCommandDisablesFuzzyMatching(): void
    {
        $this->assertTrue($this->commandRegistry->has('list-checkers'));

        // prefix and typo would match without a default command, here they are arguments of the default command
        $this->assertFalse($this->commandRegistry->has('list'));
        $this->assertFalse($this->commandRegistry->has('chekc'));
    }

    public function testFuzzyMatchingWithoutDefaultCommand(): void
    {
        $commandRegistry = new CommandRegistry([new RegularFixtureCommand(), new HiddenFixtureCommand()]);

        $this->assertTrue($commandRegistry->has('list'));
        $this->assertInstanceOf(RegularFixtureCommand::class, $commandRegistry->get('list'));
    }
}
