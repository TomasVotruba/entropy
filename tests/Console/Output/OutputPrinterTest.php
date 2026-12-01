<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\Output;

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

    public function testErrorIndentsContinuationLines(): void
    {
        $this->outputPrinter->startRecording();
        $this->outputPrinter->error("Could not process \"src/File08.php\" file, due to:\n\"Syntax error, unexpected ';'\". On line: 3");

        $this->assertSame(
            PHP_EOL . " [ERROR] Could not process \"src/File08.php\" file, due to:\n         \"Syntax error, unexpected ';'\". On line: 3" . PHP_EOL,
            $this->outputPrinter->getRecordedOutput()
        );
    }

    public function testWarningIndentsContinuationLines(): void
    {
        $this->outputPrinter->startRecording();
        $this->outputPrinter->warning("first\r\nsecond");

        $this->assertSame(PHP_EOL . " [WARNING] first\n           second" . PHP_EOL, $this->outputPrinter->getRecordedOutput());
    }

    public function testSuccessKeepsEmptyLinesEmpty(): void
    {
        $this->outputPrinter->startRecording();
        $this->outputPrinter->success("first\n\nthird");

        $this->assertSame(PHP_EOL . " [OK] first\n\n      third" . PHP_EOL, $this->outputPrinter->getRecordedOutput());
    }

    public function testSetSilent(): void
    {
        $scriptFile = sys_get_temp_dir() . '/entropy_output_printer_set_silent.php';
        file_put_contents($scriptFile, sprintf(
            '<?php require %s; $outputPrinter = new %s(new %s()); $outputPrinter->writeln("first"); $outputPrinter->setSilent(true); $outputPrinter->writeln("hidden"); $outputPrinter->setSilent(false); $outputPrinter->writeln("last");',
            var_export(__DIR__ . '/../../../vendor/autoload.php', true),
            OutputPrinter::class,
            OutputColorizer::class
        ));

        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($scriptFile));
        unlink($scriptFile);

        // line endings differ on Windows
        $this->assertSame("first\nlast\n", str_replace("\r\n", "\n", (string) $output));
    }
}
