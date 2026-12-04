<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper;

use InvalidArgumentException;
use League\Flysystem\FilesystemOperator;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapperOptions;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;

final class FlysystemStreamWrapper
{
    /** @deprecated use StreamWrapperOptions::LOCK_STORE */
    public const LOCK_STORE = StreamWrapperOptions::LOCK_STORE;

    /** @deprecated use StreamWrapperOptions::LOCK_TTL */
    public const LOCK_TTL = StreamWrapperOptions::LOCK_TTL;

    /** @deprecated use StreamWrapperOptions::OWNERSHIP_PROVIDER */
    public const OWNERSHIP_PROVIDER = StreamWrapperOptions::OWNERSHIP_PROVIDER;

    /** @deprecated 2.0.0 use StreamWrapperOptions::IGNORE_VISIBILITY_ERRORS instead */
    public const IGNORE_VISIBILITY_ERROS = 'ignore_visibility_errors';

    /** @deprecated use StreamWrapperOptions::IGNORE_VISIBILITY_ERRORS */
    public const IGNORE_VISIBILITY_ERRORS = StreamWrapperOptions::IGNORE_VISIBILITY_ERRORS;

    /** @deprecated use StreamWrapperOptions::EMULATE_DIRECTORY_LAST_MODIFIED */
    public const EMULATE_DIRECTORY_LAST_MODIFIED = StreamWrapperOptions::EMULATE_DIRECTORY_LAST_MODIFIED;

    /** @deprecated use StreamWrapperOptions::UID */
    public const UID = StreamWrapperOptions::UID;

    /** @deprecated use StreamWrapperOptions::GID */
    public const GID = StreamWrapperOptions::GID;

    /** @deprecated use StreamWrapperOptions::VISIBILITY_FILE_PUBLIC */
    public const VISIBILITY_FILE_PUBLIC = StreamWrapperOptions::VISIBILITY_FILE_PUBLIC;

    /** @deprecated use StreamWrapperOptions::VISIBILITY_FILE_PRIVATE */
    public const VISIBILITY_FILE_PRIVATE = StreamWrapperOptions::VISIBILITY_FILE_PRIVATE;

    /** @deprecated use StreamWrapperOptions::VISIBILITY_DIRECTORY_PUBLIC */
    public const VISIBILITY_DIRECTORY_PUBLIC = StreamWrapperOptions::VISIBILITY_DIRECTORY_PUBLIC;

    /** @deprecated use StreamWrapperOptions::VISIBILITY_DIRECTORY_PRIVATE */
    public const VISIBILITY_DIRECTORY_PRIVATE = StreamWrapperOptions::VISIBILITY_DIRECTORY_PRIVATE;

    /** @deprecated use StreamWrapperOptions::VISIBILITY_DEFAULT_FOR_DIRECTORIES */
    public const VISIBILITY_DEFAULT_FOR_DIRECTORIES = StreamWrapperOptions::VISIBILITY_DEFAULT_FOR_DIRECTORIES;

    /** @deprecated use StreamWrapperOptions::DEFAULT_CONFIGURATION */
    public const DEFAULT_CONFIGURATION = StreamWrapperOptions::DEFAULT_CONFIGURATION;

    /** @var array <string, FilesystemOperator> */
    public static $filesystems = [];

    /** @var array <string, array<string, bool|callable|int|OwnershipMetadataInterface|string|null>> */
    public static $config = [];

    /**
     * @param array<string, bool|callable|int|OwnershipMetadataInterface|OwnershipProviderInterface|string|null> $configuration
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
        $config = array_merge(StreamWrapperOptions::DEFAULT_CONFIGURATION, $configuration);

        $provider = $configuration[StreamWrapperOptions::OWNERSHIP_PROVIDER] ?? null;
        unset($config[StreamWrapperOptions::OWNERSHIP_PROVIDER]);

        if (null !== $provider) {
            [$uid, $gid] = (new OwnershipResolver())->resolve($provider);

            if (null === $config[StreamWrapperOptions::UID]) {
                $config[StreamWrapperOptions::UID] = $uid;
            }

            if (null === $config[StreamWrapperOptions::GID]) {
                $config[StreamWrapperOptions::GID] = $gid;
            }
        }

        $metadata = $configuration[StreamWrapperOptions::OWNERSHIP_METADATA] ?? null;

        if (null !== $metadata) {
            if (is_string($metadata)) {
                if (!is_a($metadata, OwnershipMetadataInterface::class, true)) {
                    throw new InvalidArgumentException(
                        'ownership_metadata must be an OwnershipMetadataInterface class-string or instance, or a callable'
                    );
                }

                $metadata = new $metadata();
            } elseif (!$metadata instanceof OwnershipMetadataInterface && !is_callable($metadata)) {
                throw new InvalidArgumentException(
                    'ownership_metadata must be an OwnershipMetadataInterface class-string or instance, or a callable'
                );
            }

            $config[StreamWrapperOptions::OWNERSHIP_METADATA] = $metadata;
        }

        self::$filesystems[$protocol] = $filesystem;
        self::$config[$protocol] = $config;

        return stream_wrapper_register($protocol, StreamWrapper::class, $flags);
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
