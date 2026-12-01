<?php

declare(strict_types=1);

namespace Entropy\Console\ValueObject;

use Entropy\Console\Enum\Verbosity;
use Entropy\Validation\Assert;

/**
 * @see \Entropy\Tests\Console\ValueObject\CLIRequestTest
 */
final class CLIRequest
{
    private ?string $commandName;

    /**
     * @var mixed[]
     */
    private array $arguments;

    /**
     * @var array<string, mixed>
     */
    private array $options;

    /**
     * @var Verbosity::*|null
     */
    private ?int $verbosity;

    /**
     * @param mixed[] $arguments
     * @param array<string, mixed> $options
     * @param Verbosity::*|null $verbosity
     */
    public function __construct(
        ?string $commandName,
        array $arguments = [],
        array $options = [],
        ?int $verbosity = null
    ) {
        $this->commandName = $commandName;
        $this->arguments = $arguments;
        $this->options = $options;
        $this->verbosity = $verbosity;

        Assert::allString(array_keys($options));
    }

    public function getCommandName(): ?string
    {
        return $this->commandName;
    }

    /**
     * @return mixed[]
     */
    public function getArguments(): array
    {
        return $this->arguments;
    }

    /**
     * Re-interpret a leading token (mistaken for a command name) as the first
     * positional argument of the resolved command.
     */
    public function withCommandNameAndPrependedArgument(string $commandName, string $argument): self
    {
        return new self($commandName, [$argument, ...$this->arguments], $this->options, $this->verbosity);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function option(string $name, $default = null)
    {
        return $this->options[$name] ?? $default;
    }

    /**
     * @return Verbosity::*|null null when no verbosity flag is given
     */
    public function getVerbosity(): ?int
    {
        return $this->verbosity;
    }

    public function isCommandHelp(): bool
    {
        if ($this->commandName === null) {
            return false;
        }

        return array_intersect(['h', 'help'], array_keys($this->options)) !== [];
    }
}
