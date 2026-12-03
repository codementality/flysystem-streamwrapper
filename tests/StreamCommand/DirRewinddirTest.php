<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\DirectoryAttributes;
use League\Flysystem\DirectoryListing;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\DirectoryNotFoundException;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class DirRewinddirTest extends AbstractStreamCommandTestCase
{
    use Assert;
    public function test(): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('listContents')
            ->willReturn(new DirectoryListing([
                new FileAttributes('one'),
                new FileAttributes('two'),
                new DirectoryAttributes('dir'),
            ]));
        $filesystem->expects($this->exactly(2))
            ->method('listContents')
            ->with('test');

        try {
            (new StreamWrapper($current))->getDir();
        } catch (FilesystemException $e) {
            $this->fail();
        }

        $this->assertSame('one', (new StreamWrapper($current))->dir_readdir());
        $this->assertSame('two', (new StreamWrapper($current))->dir_readdir());
        $this->assertTrue((new StreamWrapper($current))->dir_rewinddir());
        $this->assertSame('one', (new StreamWrapper($current))->dir_readdir());
    }

    public function testGetDirThrows(): void
    {
        $current = $this->getCurrent();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('listContents')
            ->willThrowException(new DirectoryNotFoundException('cannot rewind dir'));

        $this->assertFalse(@(new StreamWrapper($current))->dir_rewinddir());

        $this->expectErrorWithMessage('cannot rewind dir');
        (new StreamWrapper($current))->dir_rewinddir();
    }
}
