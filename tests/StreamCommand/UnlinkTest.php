<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\UnableToDeleteFile;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class UnlinkTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrent([
            'visibility' => 'public',
            'mimeType' => 'dontCare',
        ]);

        $this->assertTrue((new StreamWrapper($current))->unlink(self::TEST_PATH));
    }

    public function testNotExisting(): void
    {
        $current = $this->getCurrent();

        $this->assertFalse(@(new StreamWrapper($current))->unlink(self::TEST_PATH));

        $this->expectErrorWithMessage('No such file or directory');
        (new StreamWrapper($current))->unlink(self::TEST_PATH);
    }

    public function testFailed(): void
    {
        $current = $this->getCurrentMock([
            'visibility' => 'public',
            'mimeType' => 'dontCare',
        ]);
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->exactly(2))
            ->method('delete')
            ->with('test')
            ->willThrowException(UnableToDeleteFile::atLocation(self::TEST_PATH));

        $this->assertFalse(@(new StreamWrapper($current))->unlink(self::TEST_PATH));

        $this->expectErrorWithMessage('Could not delete file');
        (new StreamWrapper($current))->unlink(self::TEST_PATH);
    }
}
