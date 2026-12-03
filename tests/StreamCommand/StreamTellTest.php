<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class StreamTellTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);

        $this->assertSame(0, $wrapper->stream_tell());

        $current->handle = fopen(__FILE__, 'rb');
        if (!is_resource($current->handle)) {
            $this->fail();
        }

        fread($current->handle, 42);
        $this->assertSame(42, $wrapper->stream_tell());

        $current->alwaysAppend = true;
        $current->writeOnly = true;
        $this->assertSame(0, $wrapper->stream_tell());
    }
}
