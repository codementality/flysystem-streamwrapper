<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\OwnershipProvider;

abstract class AbstractUserGuesser implements OwnershipProviderInterface
{
    /** @var ?int */
    protected static $uid = null;

    /** @var ?int */
    protected static $gid = null;

    public static function getOwnership(): array
    {
        return [static::getUID(), static::getGID()];
    }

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

    /**
     * Determines the uid/gid the process actually creates files with, or
     * null when the detection mechanism is unavailable.
     *
     * @return null|array{0: int, 1: int} [uid, gid], or null when unavailable
     */
    abstract protected static function readOwnership(): ?array;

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

    protected static function useFallback(): void
    {
        static::$uid = (int) getmyuid();
        static::$gid = (int) getmygid();
    }
}
