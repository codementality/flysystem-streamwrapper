<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class DirectoryExistsException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Directory exists';
}
