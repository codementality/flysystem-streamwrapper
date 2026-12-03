<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class OpendirTest extends AbstractFileCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $dir = $this->testDir->createDirectory(true);
        $this->assertIsResource(opendir($dir->flysystem));
    }

    public function testNoDirectory(): void
    {
        $dir = $this->testDir->createDirectory();
        $this->expectErrorWithMessage('/Failed to open dir/i');
        opendir($dir->flysystem);
    }

    public function testFile(): void
    {
        $dir = $this->testDir->createFile(true);
        $this->expectErrorWithMessage('/Failed to open dir/i', E_WARNING);
        opendir($dir->flysystem);
    }
}
