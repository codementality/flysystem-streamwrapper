<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\StreamCommand;

use Amp\Serialization\SerializationException;
use Amp\Sync\ParcelException;
use Amp\Sync\PosixSemaphore;
use Amp\Sync\SemaphoreMutex;
use Amp\Sync\SharedMemoryParcel;
use Amp\Sync\SyncException;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapper;
use Codementality\FlysystemStreamWrapper\Tests\Assert;
use Throwable;
use function Amp\async;
use function Amp\Future\awaitAll;
use function Amp\ParallelFunctions\parallel;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

class StreamLockTest extends AbstractStreamCommandTestCase
{
    use Assert;

    public function test(): void
    {
        $current = $this->getCurrent();

        $this->assertTrue((new StreamWrapper($current))->stream_lock(LOCK_EX));
        $this->assertTrue((new StreamWrapper($current))->stream_lock(LOCK_EX));

        $other = $this->getCurrent();
        $this->assertFalse((new StreamWrapper($other))->stream_lock(LOCK_EX | LOCK_NB));

        $this->assertTrue((new StreamWrapper($current))->stream_lock(LOCK_UN));
        $this->assertTrue((new StreamWrapper($other))->stream_lock(LOCK_EX));

        $this->assertFalse((new StreamWrapper($current))->stream_lock(LOCK_EX | LOCK_NB));
    }

    #[IgnoreDeprecations]
    public function testParallelProcesses(): void
    {
        if (!extension_loaded('shmop') || !extension_loaded('sysvmsg')) {
            $this->markTestSkipped('shared-memory parallel locking requires ext-shmop and ext-sysvmsg');
        }

        try {
            $semaphore = PosixSemaphore::create(1);
            $parcel = SharedMemoryParcel::create(new SemaphoreMutex($semaphore), false);

            $parcelKey = $parcel->getKey();
            $semKey = $semaphore->getKey();
        } catch (ParcelException|SyncException $e) {
            $this->fail('cannot initiate shared memory');
        }

        try {
            $main = parallel(function () use ($parcelKey, $semKey): int {
                $current = $this->getCurrent();
                $this->assertTrue(
                    (new StreamWrapper($current))->stream_lock(LOCK_EX | LOCK_NB),
                    'Main process could not get lock'
                );

                // tell other process that the file is locked
                $parcel = SharedMemoryParcel::use(new SemaphoreMutex(PosixSemaphore::use($semKey)), $parcelKey);
                $parcel->synchronized(static function (mixed $value): bool {
                    return true;
                });

                // wait till other process is waiting vor lock
                while ($parcel->unwrap()) {
                    usleep(10000);
                }

                // lock is released by dying process
                return 1;
            });

            $other = parallel(function () use ($parcelKey, $semKey): int {
                $parcel = SharedMemoryParcel::use(new SemaphoreMutex(PosixSemaphore::use($semKey)), $parcelKey);
                while (!$parcel->unwrap()) {
                    usleep(10000);
                }

                $other = $this->getCurrent();
                $this->assertFalse(
                    (new StreamWrapper($other))->stream_lock(LOCK_EX | LOCK_NB),
                    'Other process got lock when it should be owned by main process'
                );

                $parcel->synchronized(static function (mixed $value): bool {
                    return false;
                });

                $this->assertTrue(
                    (new StreamWrapper($other))->stream_lock(LOCK_EX),
                    'Other process could not get lock'
                );

                return 2;
            });
        } catch (SerializationException $e) {
            $this->fail('this should not happen at runtime');
        }

        $result = [];
        try {
            [$errors, $values] = awaitAll([async($main), async($other)]);

            foreach ($errors as $error) {
                $this->fail($error->getMessage());
            }

            ksort($values);
            $result = array_values($values);

            $parcel->unwrap();
        } catch (Throwable $e) {
            $this->fail('timeout reached');
        }

        $this->assertSame([1, 2], $result);
    }

    public function testUnsupportedOperation(): void
    {
        $current = $this->getCurrent();

        $this->assertFalse((new StreamWrapper($current))->stream_lock(LOCK_NB));
    }
}
