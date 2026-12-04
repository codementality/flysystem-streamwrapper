<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use League\Flysystem\FilesystemOperator;

/**
 * A registry that both stores protocol data and registers the wrapper class
 * with PHP, so the two halves of "making a protocol exist" cannot be
 * performed separately.
 *
 * @see FilesystemRegistryInterface for the read-only lookups consumed by
 *   FileData.
 */
interface StreamWrapperRegistryInterface extends FilesystemRegistryInterface
{
    /**
     * Stores the protocol data AND calls stream_wrapper_register() in one
     * operation.
     *
     * The config must be pre-resolved: uid/gid as plain ints, no
     * ownership_provider key — provider resolution belongs to the caller
     * (the registrar, or the Drupal module's factory via OwnershipResolver).
     * An ownership_metadata handler (if any) is stored as an
     * OwnershipMetadataInterface instance or callable.
     *
     * @param array<string, bool|callable|int|OwnershipMetadataInterface|string|null> $config
     */
    public function register(
        string $protocol,
        FilesystemOperator $filesystem,
        array $config = [],
        int $flags = 0
    ): bool;

    public function unregister(string $protocol): bool;
}
