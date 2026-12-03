<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\FilesystemOperator;
use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

abstract class AbstractStreamCommandTestCase extends TestCase
{
    public const TEST_PROTOCOL = 'test';
    public const TEST_PATH = 'test://test';

    /**
     * Creates a test stub (no interaction verification) for the filesystem.
     *
     * @param array<string, string|bool> $methods
     */
    public function getFilesystem(array $methods = []): FilesystemOperator
    {
        $filesystem = $this->createStub(FilesystemOperator::class);
        $this->configureMethods($filesystem, $methods);

        FlysystemStreamWrapper::register(self::TEST_PROTOCOL, $filesystem);

        return $filesystem;
    }

    /**
     * Creates a test mock for the filesystem, for tests that verify interactions.
     *
     * @param array<string, string|bool> $methods
     */
    public function getFilesystemMock(array $methods = []): MockObject&FilesystemOperator
    {
        $filesystem = $this->createMock(FilesystemOperator::class);
        $this->configureMethods($filesystem, $methods);

        FlysystemStreamWrapper::register(self::TEST_PROTOCOL, $filesystem);

        return $filesystem;
    }

    /**
     * @param array<string, string|bool> $methods
     */
    public function getCurrent(array $methods = []): FileData
    {
        $this->getFilesystem($methods);

        return $this->newCurrent();
    }

    /**
     * @param array<string, string|bool> $methods
     */
    public function getCurrentMock(array $methods = []): FileData
    {
        $this->getFilesystemMock($methods);

        return $this->newCurrent();
    }

    public function tearDown(): void
    {
        FlysystemStreamWrapper::unregisterAll();

        parent::tearDown();
    }

    /**
     * @param Stub&FilesystemOperator    $filesystem
     * @param array<string, string|bool> $methods
     */
    private function configureMethods(FilesystemOperator $filesystem, array $methods): void
    {
        foreach ($methods as $method => $return) {
            if ('directoryExists' === $method) {
                continue;
            }

            $filesystem->method($method)->willReturn($return);
        }
    }

    private function newCurrent(): FileData
    {
        $current = new FileData();
        $current->setPath(self::TEST_PATH);

        return $current;
    }
}
