<?php

declare(strict_types=1);

namespace Entropy\Tests\Console\Output;

use Entropy\Console\Output\OutputColorizer;
use Iterator;
use PHPUnit\Framework\TestCase;

final class OutputColozierTest extends TestCase
{
    private OutputColorizer $outputColorizer;

    protected function setUp(): void
    {
        $this->outputColorizer = new OutputColorizer();
    }

    /**
     * @dataProvider colorizeDataProvider
     */
    public function testColorize(string $input, string $expected): void
    {
        $colorized = $this->outputColorizer->colorize($input);
        $this->assertSame($expected, $colorized);
    }

    public function testBackgroundEqualLengthHasEqualVisibleWidth(): void
    {
        $text = '[OK] No errors found.';
        $emptyLine = str_repeat(' ', strlen($text));

        $backgroundText = $this->outputColorizer->background($text, 'green');
        $backgroundEmptyLine = $this->outputColorizer->background($emptyLine, 'green');

        $this->assertSame($this->visibleWidth($backgroundEmptyLine), $this->visibleWidth($backgroundText));
    }

    /**
     * @return Iterator<array<int, string>>
     */
    public static function colorizeDataProvider(): iterable
    {
        // @note double quote must be used here, to preserve \e character as escape one
        yield ['some <fg=green>success</> next', "some \e[32msuccess\e[0m next"];
        yield ['here <bg=yellow>orange</> is', "here \e[43;30m orange \e[0m is"];
        yield ['<options=underscore>Applied checkers:</>', "\e[4mApplied checkers:\e[0m"];
        yield ['<options=bold>1) src/Foo.php</>', "\e[1m1) src/Foo.php\e[0m"];
        yield ['some <fg=grey>muted</> next', "some \e[90mmuted\e[0m next"];

        yield ['no tags at all', 'no tags at all'];
        yield ['same <fg=red>x</> and <fg=red>x</>', "same \e[31mx\e[0m and \e[31mx\e[0m"];
        yield ['<fg=red>x</> <bg=red>y</> <options=bold>z</>', "\e[31mx\e[0m \e[41;30m y \e[0m \e[1mz\e[0m"];

        // symfony/console style tags
        yield ['some <info>success</info> next', "some \e[32msuccess\e[0m next"];
        yield ['some <comment>notice</comment> next', "some \e[33mnotice\e[0m next"];
        yield ['some <error>failure</error> next', "some \e[31mfailure\e[0m next"];
        yield ['some <fg=green>success</fg=green> next', "some \e[32msuccess\e[0m next"];
        yield ['<info>one</info> and <comment>two</comment>', "\e[32mone\e[0m and \e[33mtwo\e[0m"];

        yield [
            ' * loading files from "<fg=green>%s</>" remote repository',
            " * loading files from \"\e[32m%s\e[0m\" remote repository",
        ];

        // buggy
        yield [
            ' * loading files from "<fg=green>https://github.com/rectorphp/rector-symfony.git</>" remote repository',
            " * loading files from \"\e[32mhttps://github.com/rectorphp/rector-symfony.git\e[0m\" remote repository",
        ];

        yield [
            <<<MULTILINE
some multline contents <fg=green>
all wrapped in green
</>
then finished
MULTILINE
            ,
            <<<MULTILINE
some multline contents \e[32m
all wrapped in green
\e[0m
then finished
MULTILINE
        ];
    }

    private function visibleWidth(string $text): int
    {
        // strip ANSI color escape sequences
        $stripped = (string) preg_replace('#\e\[[0-9;]*m#', '', $text);

        return strlen($stripped);
    }
}
