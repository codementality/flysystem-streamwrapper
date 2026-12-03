<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\UnableToWriteFile;
use M2MTech\FlysystemStreamWrapper\Flysystem\StreamCommand\StreamWriteCommand;
use M2MTech\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\MockObject\MockObject;

class StreamFlushTest extends AbstractStreamCommandTestCase
{
    public function test(): void
    {
        $current = $this->getCurrent();
        $current->handle = fopen('php://temp', 'wb');
        $wrapper = new StreamWrapper($current);

        $this->assertSame(0, $current->bytesWritten);
        StreamWriteCommand::run($current, 'test');
        $this->assertSame(4, $current->bytesWritten);

        $wrapper->stream_flush();
        $this->assertSame(0, $current->bytesWritten);
    }

    public function testWriteLocalCopy(): void
    {
        $current = $this->getCurrentMock();
        $current->handle = fopen('php://temp', 'wb');
        $current->workOnLocalCopy = true;
        $wrapper = new StreamWrapper($current);

        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('writeStream')
            ->with('test', $current->handle);

        $this->addToAssertionCount(1);

        $wrapper->stream_flush();
    }

    public function testInvalidResourceWarnsAndReturnsFalse(): void
    {
        $wrapper = new StreamWrapper();

        [$result, $warnings] = $this->capturingWarnings(static fn (): bool => $wrapper->stream_flush());

        $this->assertFalse($result);
        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);
        $this->assertStringContainsString('not a valid stream resource', $warnings[0][1]);
    }

    public function testWriteLocalCopyRemoteFailWarnsAndReturnsFalse(): void
    {
        $current = $this->getCurrent();
        $current->handle = fopen('php://temp', 'wb');
        $current->workOnLocalCopy = true;
        $wrapper = new StreamWrapper($current);

        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('writeStream')
            ->willThrowException(UnableToWriteFile::atLocation(self::TEST_PATH));

        [$result, $warnings] = $this->capturingWarnings(static fn (): bool => $wrapper->stream_flush());

        $this->assertFalse($result);
        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);
        $this->assertStringContainsString('Unable to sync file', $warnings[0][1]);
    }

    public function testUnknownCommandDispatchReturnsFalse(): void
    {
        $current = $this->getCurrent();
        $wrapper = new StreamWrapper($current);

        $this->assertSame(false, $wrapper->__call('stream_unknown', []));
    }

    /**
     * Runs a callback with a local error handler that records trigger_error()
     * warnings instead of surfacing them. This lets a test assert BOTH the
     * emitted warning and the value returned AFTER trigger_error() — i.e. the
     * code path that the throwing expectErrorWithMessage() helper never reaches.
     *
     * @param callable(): bool $callback
     *
     * @return array{0: bool, 1: list<array{0: int, 1: string}>}
     */
    private function capturingWarnings(callable $callback): array
    {
        $warnings = [];

        set_error_handler(
            static function (int $errno, string $message) use (&$warnings): bool {
                $warnings[] = [$errno, $message];

                return true;
            }
        );

        try {
            $result = $callback();
        } finally {
            restore_error_handler();
        }

        return [$result, $warnings];
    }
}
