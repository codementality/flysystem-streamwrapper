<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\OwnershipProvider;

final class FallbackUserGuesser extends AbstractUserGuesser
{
    /**
     * Ownership probe is unavailable by design: this variant always falls
     * back to the uid/gid of the script itself, without touching the
     * filesystem.
     *
     * @return null|array{0: int, 1: int}
     */
    protected static function readOwnership(): ?array
    {
        return null;
    }
}
