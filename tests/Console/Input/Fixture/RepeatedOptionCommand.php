<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\Input\Fixture;

use Entropy\Console\Contract\CommandInterface;

final class RepeatedOptionCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'repeated-option';
    }

    public function getDescription(): string
    {
        return 'Command description';
    }

    /**
     * @param string[] $levels
     *
     * @option $levels -l
     */
    public function run(string $path = '', array $levels = [], int $limit = 10): void
    {
    }
}
