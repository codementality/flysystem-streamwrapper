<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use ArrayIterator;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class DirReaddirTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);
        $current->dirListing = new ArrayIterator([
            new FileAttributes('one'),
            new FileAttributes('two'),
            new DirectoryAttributes('dir'),
            new FileAttributes('three'),
        ]);

        $this->assertSame('one', $wrapper->dir_readdir());
        $this->assertSame('two', $wrapper->dir_readdir());
        $this->assertSame('dir', $wrapper->dir_readdir());
        $this->assertSame('three', $wrapper->dir_readdir());
        $this->assertFalse($wrapper->dir_readdir());
    }
}
