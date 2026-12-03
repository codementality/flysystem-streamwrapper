<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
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
