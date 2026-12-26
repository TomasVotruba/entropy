<?php

namespace App\SomeNamespace;

/**
 * This class is not a declaration
 */
final class FirstClass
{
    public function run(string $class): array
    {
        // interface in a comment
        $anonymous = new class() {
        };

        $anonymousReadonly = new readonly class extends FirstParent {
        };

        $anonymousWithAttribute = new #[SomeAttribute] class implements SomeContract {
        };

        return [self::class, $class, 'trait InString', $anonymous];
    }
}

trait /* comment before name */ LastTrait
{
}

// trailing class
