<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class ReadFileTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $file = $this->testDir->createFile(true);
        $content = (string) file_get_contents($file->local);
        $size = readfile($file->flysystem);
        $this->expectOutputString($content);
        $this->assertSame(strlen($content), $size);
    }
}
