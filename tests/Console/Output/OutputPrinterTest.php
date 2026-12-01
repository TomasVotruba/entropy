<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\Output;

use Entropy\Console\Enum\Verbosity;
use Entropy\Console\Output\OutputColorizer;
use Entropy\Console\Output\OutputPrinter;
use PHPUnit\Framework\TestCase;

final class OutputPrinterTest extends TestCase
{
    private OutputPrinter $outputPrinter;

    protected function setUp(): void
    {
        $this->outputPrinter = new OutputPrinter(new OutputColorizer());
    }

    public function testNothingIsRecordedByDefault(): void
    {
        $this->outputPrinter->writeln('some text');

        $this->assertSame('', $this->outputPrinter->getRecordedOutput());
    }

    public function testRecordPlainTextWithoutColors(): void
    {
        $this->outputPrinter->startRecording();

        $this->outputPrinter->writeln('some <fg=green>success</> next');
        $this->outputPrinter->green('done');

        $this->assertSame('some success next' . PHP_EOL . 'done' . PHP_EOL, $this->outputPrinter->getRecordedOutput());
    }

    public function testRecordNewlinesAndStatusLines(): void
    {
        $this->outputPrinter->startRecording();

        $this->outputPrinter->error('Something failed');
        $this->outputPrinter->listing(['first', 'second']);

        $this->assertSame(
            PHP_EOL . ' [ERROR] Something failed' . PHP_EOL . ' * first' . PHP_EOL . ' * second' . PHP_EOL,
            $this->outputPrinter->getRecordedOutput()
        );
    }

    public function testStartRecordingResetsOutput(): void
    {
        $this->outputPrinter->startRecording();
        $this->outputPrinter->writeln('first');

        $this->outputPrinter->startRecording();
        $this->outputPrinter->writeln('second');

        $this->assertSame('second' . PHP_EOL, $this->outputPrinter->getRecordedOutput());
    }

    public function testNormalByDefault(): void
    {
        $this->assertFalse($this->outputPrinter->isQuiet());
        $this->assertFalse($this->outputPrinter->isVerbose());
        $this->assertFalse($this->outputPrinter->isDebug());
    }

    public function testQuiet(): void
    {
        $this->outputPrinter->setVerbosity(Verbosity::QUIET);

        $this->assertTrue($this->outputPrinter->isQuiet());
        $this->assertFalse($this->outputPrinter->isVerbose());
    }

    public function testVeryVerbose(): void
    {
        $this->outputPrinter->setVerbosity(Verbosity::VERY_VERBOSE);

        $this->assertTrue($this->outputPrinter->isVerbose());
        $this->assertTrue($this->outputPrinter->isVeryVerbose());
        $this->assertFalse($this->outputPrinter->isDebug());
    }

    public function testDebugIncludesVerbose(): void
    {
        $this->outputPrinter->setVerbosity(Verbosity::DEBUG);

        $this->assertFalse($this->outputPrinter->isQuiet());
        $this->assertTrue($this->outputPrinter->isVerbose());
        $this->assertTrue($this->outputPrinter->isVeryVerbose());
        $this->assertTrue($this->outputPrinter->isDebug());
    }
}
