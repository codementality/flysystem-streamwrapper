<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class FileTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $file = $this->testDir->createFile(true);
        $contentLocal = file($file->local);
        $contentFlysystem = file($file->flysystem);
        $this->assertSame($contentLocal, $contentFlysystem);
    }
}
