<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use PHPUnit\Framework\TestCase;

class StreamCastTest extends TestCase
{
    public function test(): void
    {
        $current = new FileData();
        $wrapper = new StreamWrapper($current);

        $this->assertFalse($wrapper->stream_cast(STREAM_CAST_FOR_SELECT));

        $current->handle = fopen('php://temp', 'wb');

        $this->assertIsResource($wrapper->stream_cast(STREAM_CAST_FOR_SELECT));
    }
}
