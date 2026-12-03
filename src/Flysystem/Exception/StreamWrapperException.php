<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class StreamWrapperException extends RuntimeException implements FilesystemException
{
    protected const ERROR_MESSAGE = 'Error message not defined';

    public static function atLocation(
        string $command,
        string $location,
        ?Throwable $previous = null
    ): StreamWrapperException {
        return new self("$command($location): ".static::ERROR_MESSAGE, 0, $previous);
    }
}
