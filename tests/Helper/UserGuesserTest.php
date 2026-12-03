<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper\Tests\Helper;

use M2MTech\FlysystemStreamWrapper\Flysystem\Helper\UserGuesser;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class UserGuesserTest extends TestCase
{
    #[RequiresPhpExtension('posix')]
    public function test(): void
    {
        $this->assertEquals(posix_getuid(), UserGuesser::getUID());
        $this->assertEquals(posix_getgid(), UserGuesser::getGID());
    }

    public function testFallsBackWhenOwnershipUnavailable(): void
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
     * Clears the memoised guess so the detection (and fallback) logic runs
     * again, independent of test execution order.
     */
    private function resetCachedGuess(): void
    {
        $reflection = new ReflectionClass(UserGuesser::class);
        $reflection->getProperty('uid')->setValue(null, null);
        $reflection->getProperty('gid')->setValue(null, null);
    }
}
