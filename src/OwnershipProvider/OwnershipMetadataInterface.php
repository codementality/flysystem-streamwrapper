<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\OwnershipProvider;

/**
 * Applies ownership metadata (chown/chgrp) for adapters that support it.
 *
 * Registered per protocol through the StreamWrapperOptions::OWNERSHIP_METADATA
 * option: an instance or class-string of this interface, or a callable
 * receiving ($location, $option, $value) — the same arguments the stream
 * wrapper received — and returning bool. Adapters without such a handler
 * (e.g. remote object stores) degrade gracefully: an E_USER_WARNING and
 * false from stream_metadata().
 */
interface OwnershipMetadataInterface
{
    /** STREAM_META_OWNER (int) and STREAM_META_OWNER_NAME (string) */
    public function changeOwner(string $location, int|string $user): bool;

    /** STREAM_META_GROUP (int) and STREAM_META_GROUP_NAME (string) */
    public function changeGroup(string $location, int|string $group): bool;
}
