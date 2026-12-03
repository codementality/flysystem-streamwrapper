<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class IsDirTest extends AbstractFileCommandTestCase
{
    use Assert;

    /** @noinspection PhpUnitTestsInspection */
    public function test(): void
    {
        $dir = $this->testDir->createDirectory();
        $this->assertFalse(is_dir($dir->flysystem));

        mkdir($dir->local);
        $this->assertTrue(is_dir($dir->flysystem));
    }

    /** @noinspection PhpUnitTestsInspection */
    public function testFile(): void
    {
        $file = $this->testDir->createFile(true);
        $this->assertFalse(is_dir($file->flysystem));
    }
}
