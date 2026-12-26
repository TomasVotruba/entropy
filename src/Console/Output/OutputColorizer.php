<?php

declare(strict_types=1);

namespace Entropy\Console\Output;

use Entropy\Attribute\RelatedTest;
use Entropy\Console\Enum\Color;
use Entropy\Tests\Console\Output\OutputColozierTest;

#[RelatedTest(OutputColozierTest::class)]
final class OutputColorizer
{
    private bool $useColors;

    public function __construct()
    {
        if (defined('PHPUNIT_COMPOSER_INSTALL')) {
            // enable colors during unit tests
            $this->useColors = true;
            return;
        }

        $this->useColors = $this->isTty();
    }

    /**
     * @api used in tests
     */
    public function colorize(string $text): string
    {
        // no tags, nothing to do
        if (! str_contains($text, '<')) {
            return $text;
        }

        $text = $this->normalizeSymfonyTags($text);

        // foreground colors: <fg=green>text</>
        $text = preg_replace_callback(
            '#<fg=(green|yellow|red|cyan|grey)>(.*?)</>#su',
            fn (array $match): string => $this->color($match[2], $match[1]),
            $text
        ) ?? $text;

        // background colors: <bg=green>text</>
        if (str_contains($text, '<bg=')) {
            $text = preg_replace_callback(
                '#<bg=(green|yellow|red|cyan)>(.*?)</>#su',
                fn (array $match): string => $this->background($match[2], $match[1]),
                $text
            ) ?? $text;
        }

        if (! str_contains($text, '<options=')) {
            return $text;
        }

        // underscore: <options=underscore>text</>
        $text = preg_replace_callback(
            '#<options=underscore>(.*?)</>#su',
            fn (array $match): string => $this->underscore($match[1]),
            $text
        ) ?? $text;

        // bold: <options=bold>text</>
        return preg_replace_callback(
            '#<options=bold>(.*?)</>#su',
            fn (array $match): string => $this->bold($match[1]),
            $text
        ) ?? $text;
    }

    /**
     * @api used in tests
     */
    public function underscore(string $text): string
    {
        if (! $this->useColors) {
            return $text;
        }

        return "\033[4m" . $text . "\033[0m";
    }

    /**
     * @api used in tests
     */
    public function bold(string $text): string
    {
        if (! $this->useColors) {
            return $text;
        }

        return "\033[1m" . $text . "\033[0m";
    }

    /**
     * @param Color::* $color
     */
    public function color(string $text, string $color): string
    {
        if (! $this->useColors) {
            return $text;
        }

        if ($color === Color::GREEN) {
            return "\033[32m" . $text . "\033[0m";
        }

        if ($color === Color::YELLOW) {
            return "\033[33m" . $text . "\033[0m";
        }

        if ($color === Color::RED) {
            return "\033[31m" . $text . "\033[0m";
        }

        if ($color === Color::CYAN) {
            return "\033[36m" . $text . "\033[0m";
        }

        if ($color === Color::GREY) {
            // bright black, readable on light and dark backgrounds
            return "\033[90m" . $text . "\033[0m";
        }

        throw new \RuntimeException('Unhandled color value');
    }

    /**
     * @param Color::* $color
     */
    public function background(string $text, string $color): string
    {
        $text = $this->padding($text);

        if (! $this->useColors) {
            return $text;
        }

        if ($color === Color::GREEN) {
            // background ; foreground
            return "\033[42;30m" . $text . "\033[0m";
        }

        if ($color === Color::YELLOW || $color === 'orange') {
            return "\033[43;30m" . $text . "\033[0m";
        }

        if ($color === Color::RED) {
            // WHITE on red (important)
            return "\033[41;30m" . $text . "\033[0m";
        }

        if ($color === Color::CYAN) {
            return "\033[46;30m" . $text . "\033[0m";
        }

        throw new \RuntimeException('Unhandled color value');
    }

    /**
     * Translate symfony/console style tags to the tags handled here
     */
    private function normalizeSymfonyTags(string $text): string
    {
        $text = (string) preg_replace('#<info>(.*?)</info>#su', '<fg=green>$1</>', $text);
        $text = (string) preg_replace('#<comment>(.*?)</comment>#su', '<fg=yellow>$1</>', $text);
        $text = (string) preg_replace('#<error>(.*?)</error>#su', '<fg=red>$1</>', $text);

        // explicit closing tags: </fg=green> => </>
        return (string) preg_replace('#</fg=[a-z]+>#', '</>', $text);
    }

    private function padding(string $text): string
    {
        return ' ' . $text . ' ';
    }

    private function isTty(): bool
    {
        if (function_exists('stream_isatty') && defined('STDOUT')) {
            return stream_isatty(STDOUT);
        }

        // Fallback: respect NO_COLOR if present
        return getenv('NO_COLOR') === false;
    }
}
