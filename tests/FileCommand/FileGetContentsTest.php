<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class FileGetContentsTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $file = $this->testDir->createFile(true);
        $content = (string) file_get_contents($file->flysystem);
        $this->assertStringEqualsFile($file->local, $content);

        $part = (string) file_get_contents($file->flysystem, true, null, 7, 42);
        $this->assertSame(substr($content, 7, 42), $part);
    }
}
