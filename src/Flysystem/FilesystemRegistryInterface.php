<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use League\Flysystem\FilesystemOperator;

/**
 * Read-only protocol lookups consumed by FileData.
 *
 * The seam between the stream wrapper engine and wherever protocol data
 * lives. The shipped default reads the static registrar's arrays; the
 * Drupal module supplies its own implementation as a service. Extension
 * happens by implementing this interface, not by modifying the engine.
 */
interface FilesystemRegistryInterface
{
    public function has(string $protocol): bool;

    public function getFilesystem(string $protocol): FilesystemOperator;

    /**
     * @return array<string, int|string|bool|null>
     */
    public function getConfig(string $protocol): array;
}
