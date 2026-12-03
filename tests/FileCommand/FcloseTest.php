<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class FcloseTest extends AbstractFileCommandTestCase
{
    use Assert;
    use DataProvider;

    #[\PHPUnit\Framework\Attributes\DataProvider('writeOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveWriteOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveReadWriteModeProvider')]
    public function test(string $mode): void
    {
        $file = $this->testDir->createFile();
        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        $this->assertTrue(fclose($handle));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('writeOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveWriteOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveReadWriteModeProvider')]
    public function testFailed(string $mode): void
    {
        $file = $this->testDir->createFile();
        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        fclose($handle);
        $this->assertIsClosedResource($handle);
    }
}
