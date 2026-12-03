<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class IsNotDirectoryException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Not a directory';
}
