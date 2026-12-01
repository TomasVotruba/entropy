<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\ConsoleApplication\FixtureWithListCommand;

use Entropy\Console\Contract\CommandInterface;
use Entropy\Console\Enum\ExitCode;

final class ListCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'list';
    }

    public function getDescription(): string
    {
        return 'Own list command';
    }

    /**
     * @return ExitCode::*
     */
    public function run(): int
    {
        // distinct exit code to tell it apart from the application help
        return ExitCode::ERROR;
    }
}
