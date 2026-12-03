<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Faker\Factory as Faker;

class ChgrpTest extends AbstractFileCommandTestCase
{
    public function test(): void
    {
        $faker = Faker::create();

        $this->assertFalse(chgrp($this->testDir->flysystem, $faker->word()));
    }
}
