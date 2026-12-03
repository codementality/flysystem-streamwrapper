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

class DirOpendir2Test extends AbstractStreamCommandTestCase
{
    use Assert;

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

    public function tearDown(): void
    {
        parent::tearDown();
        restore_error_handler();
    }

}
