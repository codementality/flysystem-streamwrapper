<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\Config;
use League\Flysystem\UnableToCreateDirectory;
use League\Flysystem\Visibility;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class MkdirTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('createDirectory')
            ->with('test', [Config::OPTION_VISIBILITY => Visibility::PUBLIC]);

        $this->assertTrue((new StreamWrapper($current))->mkdir(self::TEST_PATH, 0777, 42));
    }

    public function testDirectoryExists(): void
    {
        $current = $this->getCurrent([
            'visibility' => 'public',
            'mimeType' => 'dontCare', // V2
            'directoryExists' => true, // V3
        ]);

        $this->assertFalse(@(new StreamWrapper($current))->mkdir(self::TEST_PATH, 0777, 42));

        $this->expectErrorWithMessage('Directory exists');
        (new StreamWrapper($current))->mkdir(self::TEST_PATH, 0777, 42);
    }

    /** @return array<array<int|string>> */
    public static function permissionProvider(): array
    {
        return [
            [Visibility::PUBLIC, 0777],
            [Visibility::PRIVATE, 0700],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('permissionProvider')]
    public function testPermission(string $visibility, int $permission): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('createDirectory')
            ->with('test', [Config::OPTION_VISIBILITY => $visibility]);

        $this->assertTrue((new StreamWrapper($current))->mkdir(self::TEST_PATH, $permission, 42));
    }

    public function testFailed(): void
    {
        $current = $this->getCurrent();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('createDirectory')
            ->willThrowException(UnableToCreateDirectory::atLocation(self::TEST_PATH));

        $this->assertFalse(@(new StreamWrapper($current))->mkdir(self::TEST_PATH, 0777, 42));

        $this->expectErrorWithMessage('Cannot create directory');
        (new StreamWrapper($current))->mkdir(self::TEST_PATH, 0777, 42);
    }
}
