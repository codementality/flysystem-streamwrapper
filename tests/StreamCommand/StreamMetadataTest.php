<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use League\Flysystem\UnableToSetVisibility;
use League\Flysystem\UnableToWriteFile;
use League\Flysystem\Visibility;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use PHPUnit\Framework\MockObject\MockObject;

class StreamMetadataTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrent();

        $this->assertTrue(
            (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_TOUCH, 'ignored')
        );
    }

    /** @return array<array<bool|int|string>> */
    public static function metaAccessProvider(): array
    {
        return [
            [false, Visibility::PRIVATE, 0600],
            [false, Visibility::PUBLIC, 0644],
            [true, Visibility::PRIVATE, 0600],
            [true, Visibility::PUBLIC, 0644],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('metaAccessProvider')]
    public function testMetaAccess(bool $isDir, string $visibility, int $permissions): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('setVisibility')
            ->with('test', $visibility);

        if ($isDir) {
            $filesystem->method('mimeType')->willReturn('directory');
        }

        $this->assertTrue(
            (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_ACCESS, $permissions)
        );
    }

    public function testMetaAccessFail(): void
    {
        $current = $this->getCurrent();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('setVisibility')
            ->willThrowException(UnableToSetVisibility::atLocation($current->path));

        $this->assertFalse(
            @(new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_ACCESS, 0600)
        );

        $this->expectErrorWithMessage('Unable to change permissions');
        (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_ACCESS, 0600);
    }

    public function testMetaTouch(): void
    {
        $current = $this->getCurrentMock();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->expects($this->once())
            ->method('write')
            ->with('test', '');

        $this->assertTrue(
            (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_TOUCH, 'ignored')
        );

        $filesystem->method('fileExists')->willReturn(true);

        $this->assertTrue(
            (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_TOUCH, 'ignored')
        );
    }

    public function testMetaTouchFail(): void
    {
        $current = $this->getCurrent();
        /** @var MockObject $filesystem */
        $filesystem = $current->filesystem;
        $filesystem->method('write')
            ->willThrowException(UnableToWriteFile::atLocation($current->path));

        $this->assertFalse(
            @(new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_TOUCH, 'ignored')
        );

        $this->expectErrorWithMessage('Unable to write to file');
        (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_TOUCH, 'ignored');
    }

    /** @return array<array<int>> */
    public static function metaOptionProvider(): array
    {
        return [
            [STREAM_META_GROUP],
            [STREAM_META_GROUP_NAME],
            [STREAM_META_OWNER],
            [STREAM_META_OWNER_NAME],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('metaOptionProvider')]
    public function testOwnershipMetaOptionsWithoutHandler(int $option): void
    {
        $current = $this->getCurrent();

        [$result, $warnings] = $this->withCollectedErrors(
            fn (): bool => (new StreamWrapper($current))->stream_metadata(self::TEST_PATH, $option, 'ignored')
        );

        $this->assertFalse($result);
        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);
        $this->assertStringContainsString(
            'ownership metadata is not configured for this scheme',
            $warnings[0][1]
        );
    }

    public function testMetaAccessCoercesNonIntValue(): void
    {
        $current = $this->getCurrent();

        $this->assertTrue((new StreamWrapper($current))->stream_metadata(self::TEST_PATH, STREAM_META_ACCESS, '0644'));
    }
}
