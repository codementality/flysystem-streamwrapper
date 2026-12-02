<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper\Tests\StreamCommand;

use ArrayIterator;
use Generator;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\SymbolicLinkEncountered;
use M2MTech\FlysystemStreamWrapper\FlysystemStreamWrapper;
use M2MTech\FlysystemStreamWrapper\Flysystem\FileData;
use M2MTech\FlysystemStreamWrapper\Flysystem\StreamCommand\DirOpendirCommand;
use M2MTech\FlysystemStreamWrapper\Tests\Assert;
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

        $this->assertTrue(DirOpendirCommand::run(
            new FileData(),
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
        $this->assertFalse(DirOpendirCommand::run(
            new FileData(),
            self::TEST_PATH,
            42
        ));
    }

    public function testBrockenGetDir(): void
    {
        $filesystem = $this->createMock(FilesystemOperator::class);
            $filesystem
                ->method('listContents')
                ->willThrowException(SymbolicLinkEncountered::atLocation(self::TEST_PATH));;

        FlysystemStreamWrapper::register(self::TEST_PROTOCOL, $filesystem);
        //$filesystem

        $this->expectErrorWithMessage('Unsupported symbolic link encountered');
        $this->expectErrorWithMessage('/Failed to open dir/i');
        DirOpendirCommand::run(new FileData(), self::TEST_PATH, 42);
    }

    public function testGetDir(): void
    {
        $current = $this->getCurrent();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('listContents')
            ->with('test');

        // Create empty Directory listing.
        $current->dirListing = new ArrayIterator([]);
        // Convert to an array before testing.
        $list = iterator_to_array($current->dirListing);
        $this->assertContainsOnly('iterable', $list);
        
        try {
            DirOpendirCommand::getDir($current);
        } catch (FilesystemException $e) {
            $this->fail();
        }
        $this->assertInstanceOf(Generator::class, $current->dirListing);
    }
}
