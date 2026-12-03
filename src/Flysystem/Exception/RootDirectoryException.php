<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class RootDirectoryException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Directory is root';
}
