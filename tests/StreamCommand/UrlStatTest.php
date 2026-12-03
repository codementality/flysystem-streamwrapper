<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\Visibility;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class UrlStatTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('visibility')
            ->with('test')
            ->willReturn(Visibility::PUBLIC);

        $wrapper = new StreamWrapper($current);
        $stats = $wrapper->url_stat(self::TEST_PATH, 0);
        $this->assertIsArray($stats);
    }

    public function testFailed(): void
    {
        $current = $this->getCurrent();
        $wrapper = new StreamWrapper($current);

        $this->assertFalse(@$wrapper->url_stat(self::TEST_PATH, 0));

        $this->expectErrorWithMessage('Stat failed');
        $wrapper->url_stat(self::TEST_PATH, 0);
    }

    public function testSuppressErrorMessage(): void
    {
        $current = $this->getCurrent();
        $wrapper = new StreamWrapper($current);

        $this->assertFalse($wrapper->url_stat(self::TEST_PATH, STREAM_URL_STAT_QUIET));
    }
}
