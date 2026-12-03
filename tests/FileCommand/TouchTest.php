<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToWriteFile;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;

class TouchTest extends AbstractFileCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $file = $this->testDir->createFile();
        $this->assertFileDoesNotExist($file->local);
        $this->assertTrue(touch($file->flysystem));
        $this->assertFileExists($file->local);
    }

    public function testExistingFile(): void
    {
        $file = $this->testDir->createFile(true);
        $content = file_get_contents($file->local);
        $this->assertTrue(touch($file->flysystem, time()));
        $this->assertSame($content, file_get_contents($file->local));
    }

    public function testFailed(): void
    {
        $filesystem = $this->createStub(FilesystemOperator::class);
        $filesystem->method('write')->willThrowException(new UnableToWriteFile());

        FlysystemStreamWrapper::register('fail', $filesystem);
        $this->assertFalse(@touch('fail://path'));

        $this->expectErrorWithMessage('Unable to write to file');
        touch('fail://path');
    }
}
