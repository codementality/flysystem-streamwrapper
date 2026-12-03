<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\OwnershipProvider;

interface OwnershipProviderInterface
{
    /**
     * Determines the uid/gid to report in stat() results for a protocol.
     *
     * @return array{0: int, 1: int} [uid, gid]
     */
    public static function getOwnership(): array;
}
