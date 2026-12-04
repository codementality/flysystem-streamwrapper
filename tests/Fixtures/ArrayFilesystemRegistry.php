<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Fixtures;

use Codementality\FlysystemStreamWrapper\Flysystem\FilesystemRegistryInterface;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use League\Flysystem\FilesystemOperator;

final class ArrayFilesystemRegistry implements FilesystemRegistryInterface
{
    /** @var array<string, FilesystemOperator> */
    public array $filesystems = [];

    /** @var array<string, array<string, bool|callable|int|OwnershipMetadataInterface|string|null>> */
    public array $config = [];

    public function has(string $protocol): bool
    {
        return array_key_exists($protocol, $this->filesystems);
    }

    public function getFilesystem(string $protocol): FilesystemOperator
    {
        return $this->filesystems[$protocol];
    }

    public function getConfig(string $protocol): array
    {
        return $this->config[$protocol];
    }
}
