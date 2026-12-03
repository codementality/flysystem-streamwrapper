<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

class CopyTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $file = $this->testDir->createFile(true);

        $bak = '.local.to.flysystem.bak';
        $this->assertTrue(copy($file->local, $file->flysystem.$bak));
        $this->assertFileExists($file->local.$bak);
        $this->assertFileEquals($file->local, $file->local.$bak);

        $this->assertTrue(copy($file->local, $file->flysystem.$bak));
        $this->assertFileEquals($file->local, $file->local.$bak);

        $bak = '.flysystem.to.local.bak';
        $this->assertTrue(copy($file->flysystem, $file->local.$bak));
        $this->assertFileExists($file->local.$bak);
        $this->assertFileEquals($file->local, $file->local.$bak);

        $bak = '.flysystem.to.flysystem.bak';
        $this->assertTrue(copy($file->flysystem, $file->flysystem.$bak));
        $this->assertFileExists($file->local.$bak);
        $this->assertFileEquals($file->local, $file->local.$bak);

        $this->assertTrue(copy($file->flysystem, $file->flysystem.$bak));
        $this->assertFileEquals($file->local, $file->local.$bak);
    }
}
