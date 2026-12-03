<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Filesystem;

use Faker\Factory as Faker;

class TestRootDirectory extends TestDirectory
{
    public const TEST_DIR = 'testDir';
    public const FLYSYSTEM = 'flysystem';

    public function __construct(string $flysystemSeparator = '/')
    {
        parent::__construct(null, $flysystemSeparator);

        $this->local = sys_get_temp_dir().DIRECTORY_SEPARATOR.self::TEST_DIR;
        $this->flysystem = self::FLYSYSTEM.'://';

        $this->faker = Faker::create();

        $this->removeLocalDirectory();
    }
}
