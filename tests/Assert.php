<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests;

use RuntimeException;

/**
 * @method assertDirectoryDoesNotExist(string $local)
 * @method assertFileDoesNotExist(string $file)
 * @method assertIsClosedResource(resource|false $file)
 * @method assertIsNotClosedResource(resource|false $file)
 */
trait Assert
{
    public function assertPermission(string $file, int $permission): void
    {
        clearstatcache();

        $this->assertSame(decoct($permission & 0777), decoct(fileperms($file) & 0777));
    }

    /**
     * @param array<string> $args
     */
    public function __call(string $method, array $args): void
    {
        if ('assertDirectoryDoesNotExist' === $method) {
            $this->assertDirectoryDoesNotExist(...$args);
        }
        if ('assertFileDoesNotExist' === $method) {
            $this->assertFileDoesNotExist(...$args);
        }
        if ('assertIsNotClosedResource' === $method) {
            $this->assertIsResource(...array_values($args));
        }
        if ('assertIsClosedResource' === $method) {
            $this->assertIsResource(...array_values($args));
        }
    }

    public function expectErrorWithMessage(string $message, int $code = E_USER_WARNING): void
    {
        set_error_handler(
            static function (int $errorCode, string $errorMessage) use ($code) {
                if ($code !== $errorCode) {
                    return true;
                }

                restore_error_handler();

                throw new RuntimeException($errorMessage, $errorCode);
            },
            E_ALL
        );

        $this->expectException(RuntimeException::class);
        if (0 === strpos($message, '/')) {
            $this->expectExceptionMessageMatches($message);
        } else {
            $this->expectExceptionMessage($message);
        }
    }

    /**
     * Runs the callable with a collecting error handler installed.
     *
     * Use this instead of expectErrorWithMessage() when the engine's
     * catch-all would swallow the thrown assertion exception.
     *
     * @param callable(): mixed $fn
     *
     * @return array{0: mixed, 1: array<int, array{int, string}>} [result, warnings]
     */
    public function withCollectedErrors(callable $fn): array
    {
        $warnings = [];
        set_error_handler(static function (int $code, string $message) use (&$warnings): bool {
            $warnings[] = [$code, $message];

            return true;
        });

        try {
            $result = $fn();
        } finally {
            restore_error_handler();
        }

        return [$result, $warnings];
    }
}
