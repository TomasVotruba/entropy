<?php

declare(strict_types=1);

namespace Entropy\Tests\Reflection\OptionNameResolver;

use Entropy\Reflection\OptionNameResolver;
use Entropy\Tests\Reflection\OptionNameResolver\Fixture\NamedOptions;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionParameter;

final class OptionNameResolverTest extends TestCase
{
    public function test(): void
    {
        $this->assertSame(
            ['paths', 'skip-file', 'exclude', 'alias', 'dry-run', 'php-url', 'url-path', 'php8-version', 'others'],
            $this->resolveOptionNames('withArgument')
        );
    }

    public function testFirstParameterMarkedAsOption(): void
    {
        $this->assertSame(['path'], $this->resolveOptionNames('withFirstOption'));
        $this->assertSame(['path'], $this->resolveOptionNames('withSingleLineDocblock'));
    }

    /**
     * @return string[]
     */
    private function resolveOptionNames(string $methodName): array
    {
        $reflectionMethod = new ReflectionMethod(NamedOptions::class, $methodName);

        return array_map(
            static fn (ReflectionParameter $reflectionParameter): string => OptionNameResolver::resolve(
                $reflectionParameter
            ),
            $reflectionMethod->getParameters()
        );
    }
}
