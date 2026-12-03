<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class FwriteTest extends AbstractFileCommandTestCase
{
    use DataProvider;

    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('writeOnlyModeProvider')]
    public function test(string $mode): void
    {
        $file = $this->testDir->createFile(true);
        $oldSize = filesize($file->local);

        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        $this->assertSame(4, fwrite($handle, 'test'));

        fclose($handle);

        if ('w' === $mode[0]) {
            $this->assertSame(4, filesize($file->local));
        } elseif ('a' === $mode[0]) {
            $this->assertSame($oldSize + 4, filesize($file->local));
        } else {
            $this->assertSame($oldSize, filesize($file->local));
        }
    }
}
