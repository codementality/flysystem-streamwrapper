<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Fixtures;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;

final class TestUserGuesser implements OwnershipProviderInterface
{
    /** @var ?int */
    private static $uid = null;

    /** @var ?int */
    private static $gid = null;

    public static function getOwnership(): array
    {
        $ownership = self::readOwnership();
        if (null !== $ownership) {
            [self::$uid, self::$gid] = $ownership;
        } else {
            self::$uid = (int) getmyuid();
            self::$gid = (int) getmygid();
        }

        return [(int) self::$uid, (int) self::$gid];
    }

    /**
     * Determines the uid/gid the process actually creates files with, by
     * inspecting a freshly created temporary file.
     *
     * @return null|array{0: int, 1: int} [uid, gid], or null when unavailable
     */
    private static function readOwnership(): ?array
    {
        $file = tempnam(sys_get_temp_dir(), 'TestUserGuesser');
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
