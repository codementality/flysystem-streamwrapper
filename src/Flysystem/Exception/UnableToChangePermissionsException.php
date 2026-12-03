<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

final class UnableToChangePermissionsException extends RuntimeException implements FilesystemException
{
    public static function atLocation(
        string $command,
        string $location,
        string $permission,
        ?Throwable $previous = null
    ): UnableToChangePermissionsException {
        return new self("$command($location,$permission): Unable to change permissions", 0, $previous);
    }
}
