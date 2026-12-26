<?php

declare(strict_types=1);

namespace Entropy\Reflection;

use Entropy\Attribute\RelatedTest;
use Entropy\Tests\Reflection\ClassNameResolver\ClassNameResolverTest;

#[RelatedTest(ClassNameResolverTest::class)]
final class ClassNameResolver
{
    /**
     * Return the single class-like FQN declared in a PHP file, or null when the file
     * declares none or more than one.
     *
     * @return class-string|null
     */
    public static function resolveFromFilePath(string $filePath): ?string
    {
        $fqns = self::resolveNamesFromFilePath($filePath);
        if (count($fqns) === 1) {
            return $fqns[0];
        }

        return null;
    }

    /**
     * Return all class-like FQNs (class, interface, trait, enum) declared in a PHP file,
     * without autoloading or PHP-Parser. Uses token_get_all().
     *
     * @api
     * @return class-string[]
     */
    public static function resolveNamesFromFilePath(string $filePath): array
    {
        if (! is_file($filePath)) {
            return [];
        }

        $code = file_get_contents($filePath);
        if ($code === false) {
            return [];
        }

        $lastKeywordLine = self::resolveLastKeywordLine($code);
        if ($lastKeywordLine === null) {
            return [];
        }

        $tokens = token_get_all($code);

        // T_ENUM exists on PHP 8.1+, T_NAME_QUALIFIED on PHP 8.0+
        $enumTokenId = defined('T_ENUM') ? T_ENUM : null;
        $nameQualifiedTokenId = defined('T_NAME_QUALIFIED') ? T_NAME_QUALIFIED : null;

        $namespace = '';
        $fqns = [];

        // id of the previous token, whitespace and comments excluded
        $previousId = null;

        // a single-char token is a string, its [0] never equals an int token id
        foreach ($tokens as $i => $token) {
            $id = $token[0];

            if ($id === T_WHITESPACE) {
                // nothing can be declared past this line, skip the class body
                if ($token[2] > $lastKeywordLine) {
                    break;
                }

                continue;
            }

            if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
                continue;
            }

            if ($id === T_NAMESPACE) {
                $namespace = self::resolveNamespace($tokens, $i, $nameQualifiedTokenId);
            } elseif (
                in_array($id, [T_CLASS, T_INTERFACE, T_TRAIT, $enumTokenId], true)
                // skip "::class" constant and "new class (...)"
                && $previousId !== T_DOUBLE_COLON
                && $previousId !== T_NEW
            ) {
                $name = self::resolveName($tokens, $i);
                if ($name !== null) {
                    $fqns[] = $namespace !== '' ? $namespace . '\\' . $name : $name;
                }
            }

            $previousId = $id;
        }

        // De-duplicate while preserving order (in case of weird tokenization)
        /** @var class-string[] $uniqueFqns */
        $uniqueFqns = array_values(array_unique($fqns));

        return $uniqueFqns;
    }

    /**
     * Line of the last word that could declare a class-like; may also match a comment or a string,
     * tokens decide that later. Null when there is none.
     */
    private static function resolveLastKeywordLine(string $code): ?int
    {
        // "$class" and "::class" never declare anything
        $pattern = '/(?<![\w$]|::)(?:class|interface|trait|enum)\b/i';
        if (! preg_match_all($pattern, $code, $matches, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $lastMatch = end($matches[0]);

        return 1 + (int) preg_match_all('/\r\n?|\n/', substr($code, 0, $lastMatch[1]));
    }

    /**
     * Handle "namespace Foo\Bar;" and "namespace Foo\Bar {"
     *
     * @param array<int, array{0: int, 1: string, 2: int}|string> $tokens
     */
    private static function resolveNamespace(array $tokens, int $index, ?int $nameQualifiedTokenId): string
    {
        $namespace = '';
        $count = count($tokens);

        for ($i = $index + 1; $i < $count; ++$i) {
            $token = $tokens[$i];
            if ($token === ';' || $token === '{') {
                break;
            }

            // PHP 8+: T_NAME_QUALIFIED can appear; PHP 7: it's T_STRING + T_NS_SEPARATOR
            if (is_array($token) && in_array(
                $token[0],
                [T_STRING, T_NS_SEPARATOR, $nameQualifiedTokenId],
                true
            )) {
                $namespace .= $token[1];
            }
        }

        return trim($namespace, '\\');
    }

    /**
     * The first T_STRING after the class-like keyword is its name
     *
     * @param array<int, array{0: int, 1: string, 2: int}|string> $tokens
     */
    private static function resolveName(array $tokens, int $index): ?string
    {
        $count = count($tokens);

        for ($i = $index + 1; $i < $count; ++$i) {
            $token = $tokens[$i];
            if (is_array($token) && $token[0] === T_STRING) {
                return $token[1];
            }
        }

        return null;
    }
}
