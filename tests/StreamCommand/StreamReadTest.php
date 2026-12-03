<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class StreamReadTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);
        $this->assertEmpty($wrapper->stream_read(42));

        $current->writeOnly = true;
        $current->handle = fopen(__FILE__, 'rb');
        $this->assertEmpty($wrapper->stream_read(42));

        $current->writeOnly = false;
        $content = $wrapper->stream_read(42);
        $this->assertSame(42, strlen($content));
    }
}
