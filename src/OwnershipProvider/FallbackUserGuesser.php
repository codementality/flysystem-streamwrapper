<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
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
