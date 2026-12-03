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

class DirOpendir2Test extends AbstractStreamCommandTestCase
{
    use Assert;

    public function testBrokenGetDir(): void
    {
        $filesystem = $this->createStub(FilesystemOperator::class);
            $filesystem
                ->method('listContents')
                ->willThrowException(SymbolicLinkEncountered::atLocation(self::TEST_PATH));;

        FlysystemStreamWrapper::register(self::TEST_PROTOCOL, $filesystem);
        //$filesystem

        $this->expectErrorWithMessage('Unsupported symbolic link encountered');
        $this->expectErrorWithMessage('/Failed to open dir/i');
        (new StreamWrapper(new FileData()))->dir_opendir(self::TEST_PATH, 42);
    }

    public function tearDown(): void
    {
        parent::tearDown();
        restore_error_handler();
    }

}
