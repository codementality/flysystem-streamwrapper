<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;

class ClosedirTest extends AbstractFileCommandTestCase
{
    use Assert;

    /** @ */
    public function test(): void
    {
        $dir = $this->testDir->createDirectory(true);
        $handle = opendir($dir->flysystem);
        if (!is_resource($handle)) {
            $this->fail();
        }

        closedir($handle);
        $this->assertIsClosedResource($handle);
    }

    public function testNoHandle(): void
    {
        $dir = $this->testDir->createDirectory(true);
        $handle = opendir($dir->flysystem);
        if (!is_resource($handle)) {
            $this->fail();
        }

        $this->assertTrue(rewind($handle));
        closedir($handle);
    }
}
