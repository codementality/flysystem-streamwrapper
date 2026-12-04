<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use Iterator;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;
use Codementality\FlysystemStreamWrapper\Flysystem\FilesystemRegistryInterface;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapperOptions;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use Symfony\Component\Lock\Key;

final class FileData
{
    /** @var string */
    public $path;

    /** @var string */
    public $protocol;

    /** @var string */
    public $file;

    /** @var FilesystemOperator */
    public $filesystem;

    /** @var array<string, bool|callable|int|OwnershipMetadataInterface|string|null> */
    public $config = [];

    /** @var resource|false */
    public $handle = false;

    /** @var bool */
    public $writeOnly = false;

    /** @var bool */
    public $alwaysAppend = false;

    /** @var bool */
    public $workOnLocalCopy = false;

    /** @var int */
    public $writeBufferSize = 0;

    /** @var int */
    public $bytesWritten = 0;

    /** @var Key */
    public $lockKey;

    /** @var Iterator<mixed,StorageAttributes> */
    public $dirListing;

    /** @var FilesystemRegistryInterface|null */
    private static $registry = null;

    /**
     * Swaps the registry consulted by setPath(). The Drupal module points
     * this at its own registry service once, at registration time; passing
     * null restores the shipped default.
     */
    public static function useRegistry(?FilesystemRegistryInterface $registry): void
    {
        self::$registry = $registry;
    }

    private static function registry(): FilesystemRegistryInterface
    {
        return self::$registry ??= new StaticFilesystemRegistry();
    }

    public function setPath(string $path): void
    {
        $this->path = $path;
        $this->protocol = substr($path, 0, (int) strpos($path, '://'));
        $this->file = self::getFile($path);
        $this->filesystem = self::registry()->getFilesystem($this->protocol);
        $this->config = self::registry()->getConfig($this->protocol);
    }

    public static function getFile(string $path): string
    {
        return (string) substr($path, strpos($path, '://') + 3);
    }

    public function ignoreVisibilityErrors(): bool
    {
        return (bool) $this->config[StreamWrapperOptions::IGNORE_VISIBILITY_ERRORS];
    }

    public function emulateDirectoryLastModified(): bool
    {
        return (bool) $this->config[StreamWrapperOptions::EMULATE_DIRECTORY_LAST_MODIFIED];
    }
}
