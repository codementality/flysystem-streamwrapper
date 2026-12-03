<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Faker\Factory as Faker;

class ChownTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $faker = Faker::create();

        $this->assertFalse(chown($this->testDir->flysystem, $faker->word()));
    }
}
