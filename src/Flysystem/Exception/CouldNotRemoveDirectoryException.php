<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class CouldNotRemoveDirectoryException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Could not remove directory';
}
