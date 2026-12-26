<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\Input;

use Entropy\Console\CommandRegistry;
use Entropy\Console\Input\InputParser;
use Entropy\Tests\Console\Input\Fixture\ProcessCommand;
use Entropy\Tests\Console\Input\Fixture\RepeatedOptionCommand;
use PHPUnit\Framework\TestCase;

final class InputParserTest extends TestCase
{
    private InputParser $inputParser;

    protected function setUp(): void
    {
        $commandRegistry = new CommandRegistry([new ProcessCommand()]);
        $this->inputParser = new InputParser($commandRegistry);
    }

    public function test(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', 'src']);

        $this->assertSame('process', $cliRequest->getCommandName());
        $this->assertSame(['src'], $cliRequest->getArguments());
        $this->assertSame([], $cliRequest->getOptions());
    }

    public function testArrayOptions(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', 'src', '--skip', 'this', '--skip', 'that']);

        $this->assertSame([
            'skip' => ['this', 'that'],
        ], $cliRequest->getOptions());
    }

    public function testSingleStringOption(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', 'src', '--directory', 'some-path']);

        $this->assertSame([
            'directory' => ['some-path'],
        ], $cliRequest->getOptions());
    }

    public function testNumericOptionIsScalar(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', 'src', '--limit', '5']);

        $this->assertSame([
            'limit' => '5',
        ], $cliRequest->getOptions());
    }

    public function testFirstTokenShortFlag(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '-h']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame([
            'h' => true,
        ], $cliRequest->getOptions());
    }

    public function testSingleDashMultiCharKeepsRawSpelling(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/ecs', 'process', 'src', '-clear-cache']);

        $this->assertSame([
            '-clear-cache' => true,
        ], $cliRequest->getOptions());
    }

    public function testFirstTokenLongFlag(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '--help']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame([
            'help' => true,
        ], $cliRequest->getOptions());
    }

    public function testFirstTokenLongOptionWithInlineValue(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '--limit=5']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame([
            'limit' => '5',
        ], $cliRequest->getOptions());
    }

    public function testFirstTokenLongOptionWithSeparatedValue(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '--directory', 'some-path']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame([], $cliRequest->getArguments());
        $this->assertSame([
            'directory' => ['some-path'],
        ], $cliRequest->getOptions());
    }

    public function testFirstTokenLongOptionFollowedByMore(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '--limit=5', '--directory', 'some-path']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame([
            'limit' => '5',
            'directory' => ['some-path'],
        ], $cliRequest->getOptions());
    }

    public function testFlagDoesNotSwallowPath(): void
    {
        $cliRequest = $this->inputParser->parse(
            ['bin/ecs', 'process', '--config', 'ecs.php', '--clear-cache', 'src/A.php']
        );

        $this->assertSame('process', $cliRequest->getCommandName());
        $this->assertSame(['src/A.php'], $cliRequest->getArguments());
        $this->assertSame([
            'config' => ['ecs.php'],
            'clear-cache' => true,
        ], $cliRequest->getOptions());
    }

    public function testFlagBeforeConfigDoesNotSwallowPath(): void
    {
        $cliRequest = $this->inputParser->parse(
            ['bin/ecs', 'process', '--fix', '--config', 'ecs.php', 'src/A.php']
        );

        $this->assertSame(['src/A.php'], $cliRequest->getArguments());
        $this->assertSame([
            'fix' => true,
            'config' => ['ecs.php'],
        ], $cliRequest->getOptions());
    }

    public function testDoubleDashEndsOptionParsing(): void
    {
        $cliRequest = $this->inputParser->parse(
            ['bin/ecs', 'process', '--config', 'ecs.php', '--', 'src/A.php']
        );

        $this->assertSame(['src/A.php'], $cliRequest->getArguments());
        $this->assertSame([
            'config' => ['ecs.php'],
        ], $cliRequest->getOptions());
    }

    public function testShortAliasWithSeparatedValue(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', '-c', 'rector.php', 'src']);

        $this->assertSame(['src'], $cliRequest->getArguments());
        $this->assertSame([
            'config' => ['rector.php'],
        ], $cliRequest->getOptions());
    }

    public function testShortAliasWithInlineValue(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', '-c=rector.php', 'src']);

        $this->assertNull($cliRequest->getCommandName());
        $this->assertSame(['src'], $cliRequest->getArguments());
        $this->assertSame([
            'config' => ['rector.php'],
        ], $cliRequest->getOptions());
    }

    public function testShortAliasFlagDoesNotSwallowPath(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', '-n', 'src']);

        $this->assertSame(['src'], $cliRequest->getArguments());
        $this->assertSame([
            'clear-cache' => true,
        ], $cliRequest->getOptions());
    }

    public function testShortAliasAfterDoubleDashIsArgument(): void
    {
        $cliRequest = $this->inputParser->parse(['bin/rector', 'process', '--', '-c']);

        $this->assertSame(['-c'], $cliRequest->getArguments());
        $this->assertSame([], $cliRequest->getOptions());
    }

    public function testRepeatedNumericOption(): void
    {
        $inputParser = new InputParser(new CommandRegistry([new RepeatedOptionCommand()]));
        $cliRequest = $inputParser->parse(
            ['bin', 'repeated-option', '--level=1', '--level', '2', '-l', 'max', '--limit=5', '--limit=6']
        );

        $this->assertSame([
            'level' => ['1', '2', 'max'],
            // scalar parameter keeps the last value
            'limit' => '6',
        ], $cliRequest->getOptions());
    }
}
