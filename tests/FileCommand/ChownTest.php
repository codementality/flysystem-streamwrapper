<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use Codementality\FlysystemStreamWrapper\Tests\Assert;
use Faker\Factory as Faker;

class ChownTest extends AbstractFileCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $faker = Faker::create();

        [$result, $warnings] = $this->withCollectedErrors(
            fn (): bool => chown($this->testDir->flysystem, $faker->word())
        );

        $this->assertFalse($result);
        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);
        $this->assertStringContainsString(
            'ownership metadata is not configured for this scheme',
            $warnings[0][1]
        );
    }
}
