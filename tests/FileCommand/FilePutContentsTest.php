<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Faker\Factory as Faker;

class FilePutContentsTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $faker = Faker::create();

        $file = $this->testDir->createFile();
        $content = $faker->paragraphs(10, true);
        if (is_array($content)) {
            $content = implode($content);
        }
        $size = file_put_contents($file->flysystem, $content);
        $this->assertGreaterThan(10, $size);
        $this->assertStringEqualsFile($file->local, $content);
    }
}
