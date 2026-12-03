<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Filesystem\TestDirectory;
use Codementality\FlysystemStreamWrapper\Tests\Filesystem\TestRootDirectory;
use PHPUnit\Framework\TestCase;

abstract class AbstractFileCommandTestCase extends TestCase
{
    public const TEST_UID = 12345;
    public const TEST_GID = 12345;

    /** @var TestDirectory */
    protected $testDir;

    /**
     * Filesystem configuration for the registered test protocol.
     *
     * Override in subclasses that need different ownership settings, e.g. to
     * match the current process for is_writable() semantics.
     *
     * @return array<string, int>
     */
    protected function getConfiguration(): array
    {
        return [
            FlysystemStreamWrapper::UID => self::TEST_UID,
            FlysystemStreamWrapper::GID => self::TEST_GID,
        ];
    }

    public function setUp(): void
    {
        parent::setUp();

        $this->testDir = new TestRootDirectory();
        mkdir($this->testDir->local);
        $filesystem = new Filesystem(new LocalFilesystemAdapter($this->testDir->local));
        FlysystemStreamWrapper::register(TestRootDirectory::FLYSYSTEM, $filesystem, $this->getConfiguration());
    }

    public function tearDown(): void
    {
        parent::tearDown();

        FlysystemStreamWrapper::unregisterAll();
        $this->testDir->removeLocalDirectory();
    }
}
