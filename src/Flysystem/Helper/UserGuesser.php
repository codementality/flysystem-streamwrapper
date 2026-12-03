<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper\Flysystem\Helper;

class UserGuesser
{
    /** @var ?int */
    protected static $uid = null;

    /** @var ?int */
    protected static $gid = null;

    public static function getUID(): int
    {
        static::guess();

        return (int) static::$uid;
    }

    public static function getGID(): int
    {
        static::guess();

        return (int) static::$gid;
    }

    protected static function guess(): void
    {
        if (null !== static::$uid) {
            return;
        }

        $ownership = static::readOwnership();

        if (null === $ownership) {
            static::useFallback();

            return;
        }

        [static::$uid, static::$gid] = $ownership;
    }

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

    protected static function useFallback(): void
    {
        static::$uid = (int) getmyuid();
        static::$gid = (int) getmygid();
    }
}
