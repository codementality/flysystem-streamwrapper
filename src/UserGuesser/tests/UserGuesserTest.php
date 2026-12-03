<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2022-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\UserGuesser\Tests;

use Codementality\FlysystemStreamWrapper\OwnershipProvider\AbstractUserGuesser;
use Codementality\FlysystemStreamWrapper\UserGuesser\UserGuesser;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class UserGuesserTest extends TestCase
{
    #[RequiresPhpExtension('posix')]
    public function test(): void
    {
        $this->resetCachedGuess();

        try {
            $this->assertEquals(posix_getuid(), UserGuesser::getUID());
            $this->assertEquals(posix_getgid(), UserGuesser::getGID());
        } finally {
            $this->resetCachedGuess();
        }
    }

    /**
     * Clears the memoised guess so the detection logic runs again,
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
