<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests;

use Codementality\FlysystemStreamWrapper\Flysystem\FileData;
use Codementality\FlysystemStreamWrapper\Flysystem\StaticFilesystemRegistry;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Fixtures\ArrayFilesystemRegistry;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\TestCase;

class FilesystemRegistryTest extends TestCase
{
    private const PROTOCOL = 'registrytest';

    private string $directory;

    public function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/registrytest-'.uniqid();
        mkdir($this->directory);
    }

    public function tearDown(): void
    {
        FlysystemStreamWrapper::unregisterAll();
        FileData::useRegistry(null);
        @rmdir($this->directory);

        parent::tearDown();
    }

    private function filesystem(): Filesystem
    {
        return new Filesystem(new LocalFilesystemAdapter($this->directory));
    }

    public function testDefaultRegistryReadsTheRegistrarArrays(): void
    {
        $filesystem = $this->filesystem();
        FlysystemStreamWrapper::register(self::PROTOCOL, $filesystem, ['uid' => 4242]);

        $current = new FileData();
        $current->setPath(self::PROTOCOL.'://file.txt');

        $this->assertSame($filesystem, $current->filesystem);
        $this->assertSame(4242, $current->config['uid']);
    }

    public function testSwappedRegistryIsConsultedBySetPath(): void
    {
        $registry = new ArrayFilesystemRegistry();
        $registry->filesystems[self::PROTOCOL] = $this->filesystem();
        $registry->config[self::PROTOCOL] = ['uid' => 5151];
        FileData::useRegistry($registry);

        $current = new FileData();
        $current->setPath(self::PROTOCOL.'://file.txt');

        $this->assertSame($registry->filesystems[self::PROTOCOL], $current->filesystem);
        $this->assertSame(5151, $current->config['uid']);
    }

    public function testSwappingNullRestoresTheDefault(): void
    {
        FileData::useRegistry(new ArrayFilesystemRegistry());

        $filesystem = $this->filesystem();
        FlysystemStreamWrapper::register(self::PROTOCOL, $filesystem, ['uid' => 4242]);
        FileData::useRegistry(null);

        $current = new FileData();
        $current->setPath(self::PROTOCOL.'://file.txt');

        $this->assertSame($filesystem, $current->filesystem);
        $this->assertSame(4242, $current->config['uid']);
    }

    public function testDefaultRegistryRegisterStoresAndRegistersInOneOperation(): void
    {
        $registry = new StaticFilesystemRegistry();
        $filesystem = $this->filesystem();

        $this->assertTrue($registry->register(self::PROTOCOL, $filesystem, ['uid' => 6161]));

        $this->assertContains(self::PROTOCOL, stream_get_wrappers());
        $this->assertSame($filesystem, FlysystemStreamWrapper::$filesystems[self::PROTOCOL]);
        $this->assertTrue($registry->has(self::PROTOCOL));
        $this->assertSame(6161, $registry->getConfig(self::PROTOCOL)['uid']);
    }

    public function testDefaultRegistryRegisterRefusesAnAlreadyRegisteredProtocol(): void
    {
        $registry = new StaticFilesystemRegistry();
        $registry->register(self::PROTOCOL, $this->filesystem());

        $replacement = $this->filesystem();
        $this->assertFalse($registry->register(self::PROTOCOL, $replacement));

        $this->assertNotSame($replacement, FlysystemStreamWrapper::$filesystems[self::PROTOCOL]);
    }

    public function testDefaultRegistryUnregisterRemovesDataAndRegistration(): void
    {
        $registry = new StaticFilesystemRegistry();
        $registry->register(self::PROTOCOL, $this->filesystem());

        $this->assertTrue($registry->unregister(self::PROTOCOL));

        $this->assertNotContains(self::PROTOCOL, stream_get_wrappers());
        $this->assertFalse($registry->has(self::PROTOCOL));
        $this->assertNotContains(self::PROTOCOL, FlysystemStreamWrapper::getRegisteredProtocols());
    }
}
