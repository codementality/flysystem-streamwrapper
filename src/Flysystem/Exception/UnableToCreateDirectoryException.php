<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class UnableToCreateDirectoryException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Cannot create directory';
}
