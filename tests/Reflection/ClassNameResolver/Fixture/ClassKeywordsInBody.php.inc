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

        return [self::class, $class, 'trait InString', $anonymous];
    }
}

trait /* comment before name */ LastTrait
{
}

// trailing class
