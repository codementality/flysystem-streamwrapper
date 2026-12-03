<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\UnableToWriteFile;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class StreamCloseTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrent();
        $current->handle = fopen('php://temp', 'wb');
        $wrapper = new StreamWrapper($current);

        $this->assertIsNotClosedResource($current->handle);
        $wrapper->stream_close();
        $this->assertIsClosedResource($current->handle);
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

        $wrapper->stream_close();
    }

    public function testWriteLocalCopyRemoteFail(): void
    {
        $current = $this->getCurrent();
        $current->handle = fopen('php://temp', 'wb');
        $current->workOnLocalCopy = true;
        $wrapper = new StreamWrapper($current);

        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('writeStream')
            ->willThrowException(UnableToWriteFile::atLocation(self::TEST_PATH));

        $this->expectErrorWithMessage('Unable to sync file');
        $wrapper->stream_close();
    }
}
