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
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;
use Codementality\FlysystemStreamWrapper\Tests\Fixtures\TestUserGuesser;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Fixtures\FixedOwnershipProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class OwnershipProviderTest extends TestCase
{
    private const PROTOCOL = 'ownership';

    private string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/ownership-'.uniqid();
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
     * @param array<string, bool|callable|int|OwnershipProviderInterface|string> $configuration
     */
    private function register(array $configuration = []): void
    {
        FlysystemStreamWrapper::register(
            self::PROTOCOL,
            new Filesystem(new LocalFilesystemAdapter($this->directory)),
            $configuration
        );
    }

    /** @return array{uid: int, gid: int} */
    private function reportedOwnership(): array
    {
        file_put_contents(self::PROTOCOL.'://hello.txt', 'hello world');

        $stats = stat(self::PROTOCOL.'://hello.txt');
        $this->assertIsArray($stats);

        return ['uid' => (int) $stats['uid'], 'gid' => (int) $stats['gid']];
    }

    public function testClassStringProvider(): void
    {
        $this->register([FlysystemStreamWrapper::OWNERSHIP_PROVIDER => FixedOwnershipProvider::class]);

        $this->assertSame(['uid' => 1111, 'gid' => 2222], $this->reportedOwnership());
    }

    public function testInstanceProvider(): void
    {
        $this->register([FlysystemStreamWrapper::OWNERSHIP_PROVIDER => new FixedOwnershipProvider()]);

        $this->assertSame(['uid' => 1111, 'gid' => 2222], $this->reportedOwnership());
    }

    public function testCallableProvider(): void
    {
        $this->register([
            FlysystemStreamWrapper::OWNERSHIP_PROVIDER => static fn (): array => [3333, 4444],
        ]);

        $this->assertSame(['uid' => 3333, 'gid' => 4444], $this->reportedOwnership());
    }

    public function testGuesserFixtureAsProvider(): void
    {
        $this->register([FlysystemStreamWrapper::OWNERSHIP_PROVIDER => TestUserGuesser::class]);

        $ownership = $this->reportedOwnership();
        $this->assertSame((int) getmyuid(), $ownership['uid']);
        $this->assertSame((int) getmygid(), $ownership['gid']);
    }

    public function testExplicitUidAndGidOverrideProvider(): void
    {
        $this->register([
            FlysystemStreamWrapper::UID => 7777,
            FlysystemStreamWrapper::GID => 8888,
            FlysystemStreamWrapper::OWNERSHIP_PROVIDER => FixedOwnershipProvider::class,
        ]);

        $this->assertSame(['uid' => 7777, 'gid' => 8888], $this->reportedOwnership());
    }

    public function testInvalidProviderIsRejected(): void
    {
        try {
            $this->register([FlysystemStreamWrapper::OWNERSHIP_PROVIDER => 'nope']);
            $this->fail('register() should have rejected the invalid provider');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('ownership_provider must be', $exception->getMessage());
        }

        $this->assertNotContains(self::PROTOCOL, FlysystemStreamWrapper::getRegisteredProtocols());
        $this->assertNotContains(self::PROTOCOL, stream_get_wrappers());
    }

    public function testCallableProviderWithInvalidReturnValueIsRejected(): void
    {
        try {
            $this->register([
                FlysystemStreamWrapper::OWNERSHIP_PROVIDER => static fn (): int => 42,
            ]);
            $this->fail('register() should have rejected the invalid provider return value');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString(
                'ownership_provider callable must return',
                $exception->getMessage()
            );
        }

        $this->assertNotContains(self::PROTOCOL, FlysystemStreamWrapper::getRegisteredProtocols());
        $this->assertNotContains(self::PROTOCOL, stream_get_wrappers());
    }
}
