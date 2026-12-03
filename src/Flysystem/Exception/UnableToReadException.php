<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class UnableToReadException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Unable to read to file';
}
