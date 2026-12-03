<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class FreadTest extends AbstractFileCommandTestCase
{
    use DataProvider;

    #[\PHPUnit\Framework\Attributes\DataProvider('readOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    public function test(string $mode): void
    {
        $file = $this->testDir->createFile(true);
        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        rewind($handle);
        $content = (string) fread($handle, 42);
        if ('w+' === $mode) {
            $this->assertEmpty($content);
        } else {
            $this->assertSame(42, strlen($content));
        }

        fclose($handle);
    }
}
