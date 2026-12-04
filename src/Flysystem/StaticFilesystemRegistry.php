<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use League\Flysystem\FilesystemOperator;

/**
 * The shipped default registry: lookups read the static registrar's arrays,
 * registration delegates to the registrar. Dependency direction is one-way:
 * FileData → registry → registrar. Preserves standalone behaviour exactly,
 * including the undefined-key warning when a protocol is not registered.
 */
final class StaticFilesystemRegistry implements StreamWrapperRegistryInterface
{
    public function has(string $protocol): bool
    {
        return isset(FlysystemStreamWrapper::$filesystems[$protocol]);
    }

    public function getFilesystem(string $protocol): FilesystemOperator
    {
        return FlysystemStreamWrapper::$filesystems[$protocol];
    }

    public function getConfig(string $protocol): array
    {
        return FlysystemStreamWrapper::$config[$protocol];
    }

    public function register(
        string $protocol,
        FilesystemOperator $filesystem,
        array $config = [],
        int $flags = 0
    ): bool {
        return FlysystemStreamWrapper::register($protocol, $filesystem, $config, $flags);
    }

    public function unregister(string $protocol): bool
    {
        return FlysystemStreamWrapper::unregister($protocol);
    }
}
