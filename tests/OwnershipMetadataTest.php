<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests;

use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapperOptions;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;
use Codementality\FlysystemStreamWrapper\Tests\Fixtures\RecordingOwnershipMetadata;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

class OwnershipMetadataTest extends TestCase
{
    use Assert;

    private const PROTOCOL = 'ownmeta';

    private string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ownmeta-'.uniqid();
        mkdir($this->directory);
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

    /**
     * @param array<string, bool|callable|int|OwnershipMetadataInterface|OwnershipProviderInterface|string|null> $configuration
     */
    private function register(array $configuration = []): void
    {
        FlysystemStreamWrapper::register(
            self::PROTOCOL,
            new Filesystem(new LocalFilesystemAdapter($this->directory)),
            $configuration
        );
    }

    private function wrapper(): StreamWrapper
    {
        return new StreamWrapper();
    }

    public function testClassStringHandlerIsInstantiatedAtRegistration(): void
    {
        $this->register([StreamWrapperOptions::OWNERSHIP_METADATA => RecordingOwnershipMetadata::class]);

        $this->assertInstanceOf(
            RecordingOwnershipMetadata::class,
            FlysystemStreamWrapper::$config[self::PROTOCOL][StreamWrapperOptions::OWNERSHIP_METADATA]
        );
    }

    public function testInstanceHandlerReceivesOwnerOption(): void
    {
        $handler = new RecordingOwnershipMetadata();
        $this->register([StreamWrapperOptions::OWNERSHIP_METADATA => $handler]);

        $this->assertTrue(
            $this->wrapper()->stream_metadata(self::PROTOCOL.'://file.txt', STREAM_META_OWNER, 4242)
        );

        $this->assertSame([['owner', 'file.txt', 4242]], $handler->calls);
    }

    public function testInstanceHandlerReceivesGroupOption(): void
    {
        $handler = new RecordingOwnershipMetadata();
        $this->register([StreamWrapperOptions::OWNERSHIP_METADATA => $handler]);

        $this->assertTrue(
            $this->wrapper()->stream_metadata(self::PROTOCOL.'://file.txt', STREAM_META_GROUP_NAME, 'www-data')
        );

        $this->assertSame([['group', 'file.txt', 'www-data']], $handler->calls);
    }

    public function testCallableHandlerReceivesTheRawOptionAndValue(): void
    {
        $received = null;
        $this->register([
            StreamWrapperOptions::OWNERSHIP_METADATA => static function (string $location, int $option, int|string $value) use (&$received): bool {
                $received = [$location, $option, $value];

                return true;
            },
        ]);

        $this->assertTrue(
            $this->wrapper()->stream_metadata(self::PROTOCOL.'://file.txt', STREAM_META_GROUP, 4343)
        );

        $this->assertSame(['file.txt', STREAM_META_GROUP, 4343], $received);
    }

    /**
     * @return array{0: bool, 1: string} [result, warning message]
     */
    private function callCollectingWarning(int $option, int|string $value): array
    {
        $warnings = [];
        set_error_handler(static function (int $code, string $message) use (&$warnings): bool {
            $warnings[] = [$code, $message];

            return true;
        });

        try {
            $result = $this->wrapper()->stream_metadata(self::PROTOCOL.'://file.txt', $option, $value);
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $warnings);
        $this->assertSame(E_USER_WARNING, $warnings[0][0]);

        return [$result, $warnings[0][1]];
    }

    public function testHandlerReturningFalseWarnsAndReturnsFalse(): void
    {
        $handler = new RecordingOwnershipMetadata();
        $handler->result = false;
        $this->register([StreamWrapperOptions::OWNERSHIP_METADATA => $handler]);

        [$result, $warning] = $this->callCollectingWarning(STREAM_META_OWNER, 4242);

        $this->assertFalse($result);
        $this->assertStringContainsString('unable to change ownership metadata', $warning);
    }

    public function testMissingHandlerWarnsAndReturnsFalse(): void
    {
        $this->register();

        [$result, $warning] = $this->callCollectingWarning(STREAM_META_OWNER, 4242);

        $this->assertFalse($result);
        $this->assertStringContainsString(
            'ownership metadata is not configured for this scheme',
            $warning
        );
    }

    public function testHandlerThrowingWarnsAndReturnsFalse(): void
    {
        $this->register([
            StreamWrapperOptions::OWNERSHIP_METADATA => static function (): bool {
                throw new RuntimeException('boom');
            },
        ]);

        [$result, $warning] = $this->callCollectingWarning(STREAM_META_OWNER, 4242);

        $this->assertFalse($result);
        $this->assertStringContainsString('stream_metadata('.self::PROTOCOL.'://file.txt): boom', $warning);
    }

    public function testInvalidHandlerIsRejectedAtomically(): void
    {
        try {
            $this->register([StreamWrapperOptions::OWNERSHIP_METADATA => 'nope']);
            $this->fail('register() should have rejected the invalid ownership_metadata value');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('ownership_metadata must be', $exception->getMessage());
        }

        $this->assertNotContains(self::PROTOCOL, FlysystemStreamWrapper::getRegisteredProtocols());
        $this->assertNotContains(self::PROTOCOL, stream_get_wrappers());
    }
}
