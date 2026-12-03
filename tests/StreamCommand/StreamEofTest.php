<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class StreamEofTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);
        $this->assertFalse($wrapper->stream_eof());

        $current->handle = fopen('php://temp', 'w+b');
        if (!is_resource($current->handle)) {
            $this->fail();
        }

        $this->assertFalse($wrapper->stream_eof());

        fread($current->handle, 1);
        $this->assertTrue($wrapper->stream_eof());
    }
}
