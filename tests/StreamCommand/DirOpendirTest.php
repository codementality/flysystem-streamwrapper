<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use ArrayIterator;
use Generator;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\SymbolicLinkEncountered;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class DirOpendirTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $this->getFilesystem([
            'visibility' => 'public',
            'mimeType' => 'directory',
        ]);

        $this->assertTrue((new StreamWrapper(new FileData()))->dir_opendir(
            self::TEST_PATH,
            42
        ));
    }

    public function testFile(): void
    {
        $this->getFilesystem([
            'visibility' => 'public',
            'mimeType' => 'file',
        ]);

        $this->expectErrorWithMessage('/Failed to open dir/i');
        $this->assertFalse((new StreamWrapper(new FileData()))->dir_opendir(
            self::TEST_PATH,
            42
        ));
    }

    public function testGetDir(): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('listContents')
            ->with('test');

        // Create empty Directory listing.
        $current->dirListing = new ArrayIterator([]);

        try {
            (new StreamWrapper($current))->getDir();
        } catch (FilesystemException $e) {
            $this->fail();
        }
        $this->assertInstanceOf(Generator::class, $current->dirListing);
    }
}
