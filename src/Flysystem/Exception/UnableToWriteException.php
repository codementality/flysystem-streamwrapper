<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class UnableToWriteException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Unable to write to file';
}
