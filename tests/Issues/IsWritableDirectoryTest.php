<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Issues;

use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use Codementality\FlysystemStreamWrapper\Tests\FileCommand\AbstractFileCommandTestCase;

class IsWritableDirectoryTest extends AbstractFileCommandTestCase
{
    use Assert;

    /**
     * is_writable() on a stream wrapper selects the mode-bit triplet by
     * matching the reported uid/gid against the current process, so the
     * configured ownership must reflect the writing process.
     */
    protected function getConfiguration(): array
    {
        return [
            FlysystemStreamWrapper::UID => (int) getmyuid(),
            FlysystemStreamWrapper::GID => (int) getmygid(),
        ];
    }

    public function test(): void
    {
        $dir = $this->testDir->createDirectory();
        //mkdir($dir->flysystem, 0666, true);
        mkdir($dir->flysystem);
        $this->assertTrue(is_writable($dir->flysystem));
    }
}
