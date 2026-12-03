<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class UnlinkTest extends AbstractFileCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $file = $this->testDir->createFile(true);
        $this->assertFileExists($file->local);
        $this->assertTrue(unlink($file->flysystem));
        $this->assertFileDoesNotExist($file->local);
    }

    public function testFailed(): void
    {
        $file = $this->testDir->createFile();
        $this->assertFalse(@unlink($file->flysystem));

        $dir = $this->testDir->createDirectory(true);
        $this->assertFalse(@unlink($dir->flysystem));

        $this->expectErrorWithMessage('Could not delete file');
        unlink($dir->flysystem);
    }
}
