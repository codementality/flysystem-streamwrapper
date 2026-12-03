<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class FtruncateTest extends AbstractFileCommandTestCase
{
    use DataProvider;

    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('writeOnlyModeProvider')]
    public function test(string $mode): void
    {
        $file = $this->testDir->createFile(true);
        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        $this->assertTrue(ftruncate($handle, 42));
        fclose($handle);

        $this->assertSame(42, filesize($file->local));
    }
}
