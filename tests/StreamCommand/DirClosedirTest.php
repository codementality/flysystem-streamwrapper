<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class DirClosedirTest extends TestCase
{
    public function test(): void
    {
        $wrapper = new StreamWrapper();

        $this->assertTrue($wrapper->dir_closedir());
    }
}
