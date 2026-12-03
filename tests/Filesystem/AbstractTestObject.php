<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Filesystem;

use Faker\Generator as Faker;

abstract class AbstractTestObject
{
    /** @var TestDirectory */
    public $parentDirectory;

    /** @var string */
    public $name;

    /** @var string */
    public $local;

    /** @var string */
    public $flysystem;

    /** @var string */
    public $flysystemSeparator;

    /** @var Faker */
    public $faker;

    public function __construct(?TestDirectory $parent = null, string $flysystemSeparator = '/')
    {
        $this->flysystemSeparator = $flysystemSeparator;

        if (!$parent) {
            return;
        }

        $this->faker = $parent->faker;
        $this->name = $this->faker->unique()->word();

        $this->parentDirectory = $parent;
        $this->local = $parent->local.DIRECTORY_SEPARATOR.$this->name;
        $this->flysystem = $parent->flysystem.$flysystemSeparator.$this->name;
    }
}
