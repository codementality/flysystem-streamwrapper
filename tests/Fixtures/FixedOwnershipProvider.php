<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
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
