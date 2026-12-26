<?php

declare(strict_types=1);

namespace Entropy\Tests\Reflection\OptionNameResolver\Fixture;

final class NamedOptions
{
    public function withArgument(
        array $paths,
        array $skipFiles,
        array $exclude,
        string $alias,
        bool $dryRun,
        string $phpURL,
        string $URLPath,
        string $php8Version,
        string ...$others
    ): void {
    }

    /**
     * @option $paths
     */
    public function withFirstOption(array $paths): void
    {
    }

    /**
     * @option $paths
     */
    public function withSingleLineDocblock(array $paths): void
    {
    }
}
