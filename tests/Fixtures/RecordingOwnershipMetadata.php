<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\Fixtures;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;

final class RecordingOwnershipMetadata implements OwnershipMetadataInterface
{
    /** @var array<int, array{string, string, int|string}> */
    public array $calls = [];

    public bool $result = true;

    public function changeOwner(string $location, int|string $user): bool
    {
        $this->calls[] = ['owner', $location, $user];

        return $this->result;
    }

    public function changeGroup(string $location, int|string $group): bool
    {
        $this->calls[] = ['group', $location, $group];

        return $this->result;
    }
}
