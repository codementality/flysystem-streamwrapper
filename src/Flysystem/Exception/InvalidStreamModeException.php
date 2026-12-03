<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

final class InvalidStreamModeException extends RuntimeException implements FilesystemException
{
    public static function atLocation(
        string $command,
        string $location,
        string $mode,
        ?Throwable $previous = null
    ): InvalidStreamModeException {
        return new self(
            "$command($location): Failed to open stream: '$mode' is not a valid mode",
            0,
            $previous
        );
    }
}
