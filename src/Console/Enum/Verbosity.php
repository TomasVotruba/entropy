<?php

declare(strict_types=1);

namespace Entropy\Console\Enum;

/**
 * Set by the global "-q", "-v", "-vv" and "-vvv" flags
 */
final class Verbosity
{
    public const QUIET = 16;

    public const NORMAL = 32;

    public const VERBOSE = 64;

    public const VERY_VERBOSE = 128;

    public const DEBUG = 256;
}
