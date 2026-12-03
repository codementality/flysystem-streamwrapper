<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class IsReadableTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $file = $this->testDir->createFile();
        $this->assertFalse(is_readable($file->flysystem));

        $file = $this->testDir->createFile(true);
        $this->assertTrue(is_readable($file->flysystem));

        $this->assertTrue(is_readable($this->testDir->flysystem));
    }
}
