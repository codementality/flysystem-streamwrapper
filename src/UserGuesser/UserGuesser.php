<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\UserGuesser;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\AbstractUserGuesser;

class UserGuesser extends AbstractUserGuesser
{
    /**
     * Determines the uid/gid the process actually creates files with, by
     * inspecting a freshly created temporary file.
     *
     * @return null|array{0: int, 1: int} [uid, gid], or null when unavailable
     */
    protected static function readOwnership(): ?array
    {
        $file = tempnam(sys_get_temp_dir(), 'UserGuesser');
        if (false === $file) {
            return null;
        }

        file_put_contents($file, 'guessing');
        $stats = stat($file);
        unlink($file);

        if (false === $stats) {
            return null;
        }

        return [(int) $stats['uid'], (int) $stats['gid']];
    }
}
