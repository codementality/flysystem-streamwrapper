<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\OwnershipProvider\Tests;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\AbstractUserGuesser;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\FallbackUserGuesser;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class FallbackUserGuesserTest extends TestCase
{
    public function test(): void
    {
        $this->resetCachedGuess();

        try {
            $this->assertSame((int) getmyuid(), FallbackUserGuesser::getUID());
            $this->assertSame((int) getmygid(), FallbackUserGuesser::getGID());
        } finally {
            $this->resetCachedGuess();
        }
    }

    /**
     * Clears the memoised guess so the fallback logic runs again,
     * independent of test execution order. The statics are declared on the
     * abstract base and shared across the class family.
     */
    private function resetCachedGuess(): void
    {
        $reflection = new ReflectionClass(AbstractUserGuesser::class);
        $reflection->getProperty('uid')->setValue(null, null);
        $reflection->getProperty('gid')->setValue(null, null);
    }
}
