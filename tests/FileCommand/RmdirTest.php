<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class RmdirTest extends AbstractFileCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $dir = $this->testDir->createDirectory(true);

        $this->assertDirectoryExists($dir->local);
        $this->assertTrue(rmdir($dir->flysystem));
        $this->assertDirectoryDoesNotExist($dir->local);
        $this->assertTrue(rmdir($dir->flysystem));
    }

    public function testWithContent(): void
    {
        $dir = $this->testDir->createDirectory(true);
        $dir->createFile(true);

        $this->assertDirectoryExists($dir->local);

        $this->assertFalse(@rmdir($dir->flysystem));
        $this->assertDirectoryExists($dir->local);

        $this->expectErrorWithMessage('Directory not empty');
        rmdir($dir->flysystem);
    }

    public function testRoot(): void
    {
        $this->assertFalse(@rmdir($this->testDir->flysystem));
        $this->assertFalse(@rmdir($this->testDir->flysystem.'/'));
        $this->assertDirectoryExists($this->testDir->local);

        $this->expectErrorWithMessage('Directory is root');
        rmdir($this->testDir->flysystem);
    }
}
