<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class DirectoryNotFoundException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'Failed to open dir';
}
