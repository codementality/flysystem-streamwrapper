<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Faker\Factory as Faker;
use Codementality\FlysystemStreamWrapper\Tests\Assert;

class FflushTest extends AbstractFileCommandTestCase
{
    use Assert;
    use DataProvider;

    #[\PHPUnit\Framework\Attributes\DataProvider('writeOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveWriteOnlyModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('readWriteModeProvider')]
    #[\PHPUnit\Framework\Attributes\DataProvider('exclusiveReadWriteModeProvider')]
    public function test(string $mode): void
    {
        $faker = Faker::create();

        $file = $this->testDir->createFile();
        $handle = fopen($file->flysystem, $mode);
        if (!is_resource($handle)) {
            $this->fail();
        }

        $content = $faker->word();
        fwrite($handle, $content);
        $this->assertFileDoesNotExist($file->local);

        $this->assertTrue(fflush($handle));
        $this->assertFileExists($file->local);
        $this->assertStringEqualsFile($file->local, $content);

        fclose($handle);
    }
}
