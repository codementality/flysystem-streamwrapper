<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;
use InvalidArgumentException;

/**
 * Resolves an ownership provider into a [uid, gid] pair.
 *
 * Self-contained so both the standalone registrar
 * (FlysystemStreamWrapper::register()) and the Drupal module's factory can
 * call it without the registrar being loaded. Pluggable extension happens
 * via OwnershipProviderInterface implementations, not via this class.
 */
final class OwnershipResolver
{
    /**
     * @param mixed $provider an OwnershipProviderInterface class-string or
     *                        instance, or a callable returning [uid, gid]
     *
     * @return array{0: int, 1: int}
     *
     * @throws InvalidArgumentException when the provider is not resolvable
     */
    public function resolve(mixed $provider): array
    {
        $viaInterface = $provider instanceof OwnershipProviderInterface
            || (is_string($provider) && is_a($provider, OwnershipProviderInterface::class, true));

        if ($viaInterface) {
            /** @var array{0: int, 1: int} $ownership */
            $ownership = $provider::getOwnership();

            return [(int) $ownership[0], (int) $ownership[1]];
        }

        if (is_callable($provider)) {
            $ownership = $provider();

            if (is_array($ownership)
                && 2 === count($ownership)
                && isset($ownership[0], $ownership[1])
                && is_int($ownership[0])
                && is_int($ownership[1])
            ) {
                return [$ownership[0], $ownership[1]];
            }

            throw new InvalidArgumentException('ownership_provider callable must return a [uid, gid] pair');
        }

        throw new InvalidArgumentException(
            'ownership_provider must be an OwnershipProviderInterface class-string or instance, or a callable'
        );
    }
}
