<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class DirectoryNotEmptyException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Directory not empty';
}
