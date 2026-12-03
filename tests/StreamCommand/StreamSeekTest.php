<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class StreamSeekTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);

        $this->assertFalse($wrapper->stream_seek(0));

        $end = filesize(__FILE__);
        $current->handle = fopen(__FILE__, 'rb');
        if (!is_resource($current->handle)) {
            $this->fail();
        }

        $this->assertTrue($wrapper->stream_seek(23));
        $this->assertSame(23, ftell($current->handle));

        $this->assertTrue($wrapper->stream_seek(23, SEEK_CUR));
        $this->assertSame(2 * 23, ftell($current->handle));

        $this->assertTrue($wrapper->stream_seek(-23, SEEK_END));
        $this->assertSame($end - 23, ftell($current->handle));
    }
}
