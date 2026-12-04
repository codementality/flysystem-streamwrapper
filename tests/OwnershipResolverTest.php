<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests;

use Codementality\FlysystemStreamWrapper\OwnershipResolver;
use Codementality\FlysystemStreamWrapper\Tests\Fixtures\FixedOwnershipProvider;
use PHPUnit\Framework\TestCase;

class OwnershipResolverTest extends TestCase
{
    public function testInstanceProvider(): void
    {
        $ownership = (new OwnershipResolver())->resolve(new FixedOwnershipProvider());

        $this->assertSame([1111, 2222], $ownership);
    }

    public function testClassStringProvider(): void
    {
        $ownership = (new OwnershipResolver())->resolve(FixedOwnershipProvider::class);

        $this->assertSame([1111, 2222], $ownership);
    }

    public function testCallableProvider(): void
    {
        $ownership = (new OwnershipResolver())->resolve(static fn (): array => [3333, 4444]);

        $this->assertSame([3333, 4444], $ownership);
    }

    public function testCallableProviderWithInvalidReturnValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ownership_provider callable must return a [uid, gid] pair');

        (new OwnershipResolver())->resolve(static fn (): int => 42);
    }

    public function testInvalidProviderIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ownership_provider must be an OwnershipProviderInterface class-string or instance, or a callable');

        (new OwnershipResolver())->resolve('nope');
    }
}
