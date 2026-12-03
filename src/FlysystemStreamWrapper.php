<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper;

use InvalidArgumentException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\Visibility;
use M2MTech\FlysystemStreamWrapper\Flysystem\Helper\OwnershipProviderInterface;
use M2MTech\FlysystemStreamWrapper\Flysystem\Helper\UserGuesser;
use M2MTech\FlysystemStreamWrapper\Flysystem\StreamWrapper;

final class FlysystemStreamWrapper
{
    public const LOCK_STORE = 'lock_store';
    public const LOCK_TTL = 'lock_ttl';

    public const OWNERSHIP_PROVIDER = 'ownership_provider';

    /** @deprecated 2.0.0 use FlysystemStreamWrapper::IGNORE_VISIBILITY_ERRORS instead */
    public const IGNORE_VISIBILITY_ERROS = 'ignore_visibility_errors';

    public const IGNORE_VISIBILITY_ERRORS = 'ignore_visibility_errors';

    public const EMULATE_DIRECTORY_LAST_MODIFIED = 'emulate_directory_last_modified';

    public const UID = 'uid';
    public const GID = 'gid';

    public const VISIBILITY_FILE_PUBLIC = 'visibility_file_public';
    public const VISIBILITY_FILE_PRIVATE = 'visibility_file_private';
    public const VISIBILITY_DIRECTORY_PUBLIC = 'visibility_directory_public';
    public const VISIBILITY_DIRECTORY_PRIVATE = 'visibility_directory_private';
    public const VISIBILITY_DEFAULT_FOR_DIRECTORIES = 'visibility_default_for_directories';

    public const DEFAULT_CONFIGURATION = [
        self::LOCK_STORE => 'flock:///tmp',
        self::LOCK_TTL => 300,

        self::IGNORE_VISIBILITY_ERRORS => false,
        self::EMULATE_DIRECTORY_LAST_MODIFIED => false,

        self::UID => null,
        self::GID => null,
        self::OWNERSHIP_PROVIDER => null,

        self::VISIBILITY_FILE_PUBLIC => 0644,
        self::VISIBILITY_FILE_PRIVATE => 0600,
        self::VISIBILITY_DIRECTORY_PUBLIC => 0755,
        self::VISIBILITY_DIRECTORY_PRIVATE => 0700,
        self::VISIBILITY_DEFAULT_FOR_DIRECTORIES => Visibility::PRIVATE,
    ];

    /** @var array <string, FilesystemOperator> */
    public static $filesystems = [];

    /** @var array <string, array<string, int|string|bool|null>> */
    public static $config = [];

    /**
     * @param array<string, bool|callable|int|OwnershipProviderInterface|string> $configuration
     */
    public static function register(
        string $protocol,
        FilesystemOperator $filesystem,
        array $configuration = [],
        int $flags = 0
    ): bool {
        if (self::streamWrapperExists($protocol)) {
            return false;
        }

        /** @var array<string, bool|int|string|null> $config */
        $config = array_merge(self::DEFAULT_CONFIGURATION, $configuration);

        $provider = $configuration[self::OWNERSHIP_PROVIDER] ?? null;
        unset($config[self::OWNERSHIP_PROVIDER]);

        if (null !== $provider) {
            [$uid, $gid] = self::resolveOwnership($provider);

            if (null === $config[self::UID]) {
                $config[self::UID] = $uid;
            }

            if (null === $config[self::GID]) {
                $config[self::GID] = $gid;
            }
        }

        if (null === $config[self::UID]) {
            $config[self::UID] = UserGuesser::getUID();
        }

        if (null === $config[self::GID]) {
            $config[self::GID] = UserGuesser::getGID();
        }

        self::$filesystems[$protocol] = $filesystem;
        self::$config[$protocol] = $config;

        return stream_wrapper_register($protocol, StreamWrapper::class, $flags);
    }

    /**
     * @param mixed $provider
     *
     * @return array{0: int, 1: int}
     */
    private static function resolveOwnership(mixed $provider): array
    {
        $viaInterface = $provider instanceof OwnershipProviderInterface
            || (is_string($provider) && is_a($provider, OwnershipProviderInterface::class, true));

        if ($viaInterface) {
            /** @var array{0: int, 1: int} $ownership */
            $ownership = $provider::getOwnership();

            return [(int) $ownership[0], (int) $ownership[1]];
        }

        if (is_callable($provider)) {
            $ownership = $provider();

            if (is_array($ownership)
                && 2 === count($ownership)
                && isset($ownership[0], $ownership[1])
                && is_int($ownership[0])
                && is_int($ownership[1])
            ) {
                return [$ownership[0], $ownership[1]];
            }

            throw new InvalidArgumentException('ownership_provider callable must return a [uid, gid] pair');
        }

        throw new InvalidArgumentException(
            'ownership_provider must be an OwnershipProviderInterface class-string or instance, or a callable'
        );
    }

    public static function unregister(string $protocol): bool
    {
        if (!self::streamWrapperExists($protocol)) {
            return false;
        }

        unset(self::$config[$protocol], self::$filesystems[$protocol]);

        return stream_wrapper_unregister($protocol);
    }

    public static function unregisterAll(): void
    {
        foreach (self::getRegisteredProtocols() as $protocol) {
            self::unregister($protocol);
        }
    }

    /** @return array<int, string> */
    public static function getRegisteredProtocols(): array
    {
        return array_keys(self::$filesystems);
    }

    public static function streamWrapperExists(string $protocol): bool
    {
        return in_array($protocol, stream_get_wrappers(), true);
    }
}
