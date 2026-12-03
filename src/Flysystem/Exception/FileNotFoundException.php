<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem\Exception;

final class FileNotFoundException extends StreamWrapperException
{
    protected const ERROR_MESSAGE = 'No such file or directory';
}
