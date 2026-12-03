<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Fixtures;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;

final class FixedOwnershipProvider implements OwnershipProviderInterface
{
    public static function getOwnership(): array
    {
        return [1111, 2222];
    }
}
