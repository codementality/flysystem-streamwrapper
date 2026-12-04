<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use League\Flysystem\Visibility;

/**
 * The configuration keys and defaults understood by the stream wrapper.
 *
 * Neutral home for the option keys so engine code never has to load the
 * registrar (FlysystemStreamWrapper) to read them; FlysystemStreamWrapper
 * keeps deprecated aliases pointing here for backwards compatibility.
 */
final class StreamWrapperOptions
{
    public const LOCK_STORE = 'lock_store';
    public const LOCK_TTL = 'lock_ttl';

    public const OWNERSHIP_PROVIDER = 'ownership_provider';

    public const OWNERSHIP_METADATA = 'ownership_metadata';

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
        self::OWNERSHIP_METADATA => null,

        self::VISIBILITY_FILE_PUBLIC => 0644,
        self::VISIBILITY_FILE_PRIVATE => 0600,
        self::VISIBILITY_DIRECTORY_PUBLIC => 0755,
        self::VISIBILITY_DIRECTORY_PRIVATE => 0700,
        self::VISIBILITY_DEFAULT_FOR_DIRECTORIES => Visibility::PRIVATE,
    ];
}
