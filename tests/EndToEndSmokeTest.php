<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests;

use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class EndToEndSmokeTest extends TestCase
{
    use Assert;

    private const PROTOCOL = 'e2e';

    private string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/e2e-'.uniqid();
        mkdir($this->directory);

        $filesystem = new Filesystem(new LocalFilesystemAdapter($this->directory));
        FlysystemStreamWrapper::register(self::PROTOCOL, $filesystem);
    }

    public function tearDown(): void
    {
        FlysystemStreamWrapper::unregisterAll();

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($this->directory);

        parent::tearDown();
    }

    public function testWriteAndRead(): void
    {
        $this->assertSame(11, file_put_contents(self::PROTOCOL.'://hello.txt', 'hello world'));

        $this->assertTrue(file_exists(self::PROTOCOL.'://hello.txt'));
        $this->assertSame('hello world', file_get_contents(self::PROTOCOL.'://hello.txt'));
        $this->assertSame(11, filesize(self::PROTOCOL.'://hello.txt'));
    }

    public function testStreamHandleFlow(): void
    {
        file_put_contents(self::PROTOCOL.'://hello.txt', 'hello world');

        $handle = fopen(self::PROTOCOL.'://hello.txt', 'rb');
        $this->assertIsResource($handle);

        $this->assertSame('hello', fread($handle, 5));
        $this->assertSame(5, ftell($handle));

        $this->assertSame(0, fseek($handle, -5, SEEK_END));
        $this->assertSame('world', fread($handle, 5));

        fclose($handle);
    }

    public function testStat(): void
    {
        file_put_contents(self::PROTOCOL.'://hello.txt', 'hello world');

        $stats = stat(self::PROTOCOL.'://hello.txt');
        $this->assertIsArray($stats);
        $this->assertSame('644', sprintf('%o', $stats['mode'] & 0777));
        $this->assertSame(11, $stats['size']);
    }

    public function testDirectories(): void
    {
        $this->assertTrue(mkdir(self::PROTOCOL.'://subdir'));
        $this->assertTrue(is_dir(self::PROTOCOL.'://subdir'));

        file_put_contents(self::PROTOCOL.'://subdir/a.txt', 'a');
        $this->assertSame(['a.txt'], scandir(self::PROTOCOL.'://subdir'));
    }

    public function testRenameAndUnlink(): void
    {
        file_put_contents(self::PROTOCOL.'://hello.txt', 'hello world');

        $this->assertTrue(rename(self::PROTOCOL.'://hello.txt', self::PROTOCOL.'://renamed.txt'));
        $this->assertTrue(file_exists(self::PROTOCOL.'://renamed.txt'));
        $this->assertFalse(file_exists(self::PROTOCOL.'://hello.txt'));

        $this->assertTrue(unlink(self::PROTOCOL.'://renamed.txt'));
        $this->assertFalse(file_exists(self::PROTOCOL.'://renamed.txt'));
    }

    public function testRmdirRefusesNonEmptyDirectory(): void
    {
        mkdir(self::PROTOCOL.'://subdir');
        file_put_contents(self::PROTOCOL.'://subdir/a.txt', 'a');

        $this->expectErrorWithMessage('Directory not empty');
        rmdir(self::PROTOCOL.'://subdir');
        $this->assertTrue(is_dir(self::PROTOCOL.'://subdir'));
    }

    public function testRmdirAfterEmptying(): void
    {
        mkdir(self::PROTOCOL.'://subdir');
        file_put_contents(self::PROTOCOL.'://subdir/a.txt', 'a');
        $this->assertTrue(unlink(self::PROTOCOL.'://subdir/a.txt'));

        $this->assertTrue(rmdir(self::PROTOCOL.'://subdir'));
        $this->assertFalse(is_dir(self::PROTOCOL.'://subdir'));
    }

    public function testUnregister(): void
    {
        FlysystemStreamWrapper::unregisterAll();

        $this->assertNotContains(self::PROTOCOL, stream_get_wrappers());
    }
}
