<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\CommandRegistry\Fixture;

use Entropy\Console\Contract\AliasedCommandInterface;

final class AliasedFixtureCommand implements AliasedCommandInterface
{
    public function getName(): string
    {
        return 'process';
    }

    public function getDescription(): string
    {
        return 'A command with aliases';
    }

    public function getAliases(): array
    {
        return ['p'];
    }

    public function run(): int
    {
        return 0;
    }
}
