<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 *
 * (c) 2021-2023 m2m server software gmbh <tech@m2m.at>
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace M2MTech\FlysystemStreamWrapper\Flysystem;

use League\Flysystem\FilesystemException;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use M2MTech\FlysystemStreamWrapper\Flysystem\Exception\UnableToChangePermissionsException;
use M2MTech\FlysystemStreamWrapper\Flysystem\Exception\UnableToWriteException;
use M2MTech\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\Lock;
use Symfony\Component\Lock\Store\StoreFactory;
use Throwable;

/**
 * @method url_stat(string $path, int $int)
 */
final class StreamWrapper
{
    /** @var FileData */
    private $current;

    public function __construct(?FileData $current = null)
    {
        $this->current = $current ?? new FileData();
    }

    /**
     * @param array<int|string> $args
     *
     * @return array<int|string,int|string>|string|bool
     */
    public function __call(string $method, array $args)
    {
        $class = __NAMESPACE__.'\\StreamCommand\\'.str_replace('_', '', ucwords($method, '_')).'Command';
        if (class_exists($class)) {
            return $class::run($this->current, ...$args);
        }

        return false;
    }

    /** @var resource */
    public $context;

    public function dir_closedir(): bool
    {
        unset($this->current->dirListing);

        return true;
    }

    public function stream_close(): void
    {
        if (!is_resource($this->current->handle)) {
            return;
        }

        if ($this->current->workOnLocalCopy) {
            fflush($this->current->handle);
            rewind($this->current->handle);

            try {
                $this->current->filesystem->writeStream($this->current->file, $this->current->handle);
            } catch (FilesystemException $e) {
                trigger_error(
                    'stream_close('.$this->current->path.') Unable to sync file : '.$this->collectErrorMessage($e),
                    E_USER_WARNING
                );
            }

            if (!is_resource($this->current->handle)) {
                return;
            }
        }

        fclose($this->current->handle);
    }

    public function stream_flush(): bool
    {
        if (!is_resource($this->current->handle)) {
            trigger_error(
                'stream_flush(): Supplied resource is not a valid stream resource',
                E_USER_WARNING
            );

            return false;
        }

        $success = fflush($this->current->handle);

        if ($this->current->workOnLocalCopy) {
            fflush($this->current->handle);
            $currentPosition = ftell($this->current->handle);
            rewind($this->current->handle);

            try {
                $this->current->filesystem->writeStream($this->current->file, $this->current->handle);
            } catch (FilesystemException $e) {
                trigger_error(
                    'stream_flush('.$this->current->path.') Unable to sync file : '.$this->collectErrorMessage($e),
                    E_USER_WARNING
                );
                $success = false;
            }

            if (false !== $currentPosition) {
                if (is_resource($this->current->handle)) {
                    fseek($this->current->handle, $currentPosition);
                }
            }
        }

        $this->current->bytesWritten = 0;

        return $success;
    }

    /** @return array<int|string,int|string>|false */
    public function stream_stat()
    {
        return $this->url_stat($this->current->path, 0);
    }

    public function triggerError(FilesystemException $e): bool
    {
        trigger_error($this->collectErrorMessage($e), E_USER_WARNING);

        return false;
    }

    protected function collectErrorMessage(Throwable $e): string
    {
        $message = $e->getMessage();
        $previous = $e->getPrevious();
        if (!$previous instanceof Throwable) {
            return $message;
        }

        return $message.' : '.$this->collectErrorMessage($previous);
    }

    public function stream_write(string $data): int
    {
        if (!is_resource($this->current->handle)) {
            return 0;
        }

        if ($this->current->alwaysAppend) {
            fseek($this->current->handle, 0, SEEK_END);
        }

        $size = (int) fwrite($this->current->handle, $data);
        $this->current->bytesWritten += $size;

        if ($this->current->alwaysAppend) {
            fseek($this->current->handle, 0, SEEK_SET);
        }

        if ($this->current->writeBufferSize && $this->current->bytesWritten >= $this->current->writeBufferSize) {
            $this->stream_flush();
        }

        return $size;
    }

    public function stream_read(int $count): string
    {
        if ($this->current->writeOnly || !is_resource($this->current->handle) || $count < 1) {
            return '';
        }

        return (string) fread($this->current->handle, $count);
    }

    public function stream_tell(): int
    {
        if (!is_resource($this->current->handle)) {
            return 0;
        }

        if ($this->current->alwaysAppend && $this->current->writeOnly) {
            return 0;
        }

        return (int) ftell($this->current->handle);
    }

    public function stream_eof(): bool
    {
        if (!is_resource($this->current->handle)) {
            return false;
        }

        return feof($this->current->handle);
    }

    /**
     * @noinspection PhpMissingReturnTypeInspection
     * @noinspection PhpUnusedParameterInspection
     *
     * @return resource|false
     */
    public function stream_cast(int $cast_as)
    {
        return $this->current->handle;
    }

    public function stream_truncate(int $new_size): bool
    {
        if (!is_resource($this->current->handle) || $new_size < 0) {
            return false;
        }

        return ftruncate($this->current->handle, $new_size);
    }

    public function stream_set_option(int $option, int $arg1, ?int $arg2): bool
    {
        if (!is_resource($this->current->handle)) {
            return false;
        }

        switch ($option) {
            case STREAM_OPTION_BLOCKING:
                return stream_set_blocking($this->current->handle, 1 === $arg1);

            case STREAM_OPTION_READ_BUFFER:
                return 0 === stream_set_read_buffer(
                    $this->current->handle,
                    STREAM_BUFFER_NONE === $arg1 ? 0 : (int) $arg2
                );

            case STREAM_OPTION_WRITE_BUFFER:
                $this->current->writeBufferSize = STREAM_BUFFER_NONE === $arg1 ? 0 : (int) $arg2;

                return true;

            case STREAM_OPTION_READ_TIMEOUT:
                return stream_set_timeout($this->current->handle, $arg1, (int) $arg2);
        }

        return false;
    }

    public function stream_seek(int $offset, int $whence = SEEK_SET): bool
    {
        if (!is_resource($this->current->handle)) {
            return false;
        }

        return 0 === fseek($this->current->handle, $offset, $whence);
    }

    public function stream_lock(int $operation): bool
    {
        if (null === $this->current->lockKey) {
            $this->current->lockKey = new Key($this->current->path);
        }

        $store = StoreFactory::createStore((string) $this->current->config[FlysystemStreamWrapper::LOCK_STORE]);
        $lock = new Lock(
            $this->current->lockKey,
            $store,
            (float) $this->current->config[FlysystemStreamWrapper::LOCK_TTL],
            false
        );

        switch ($operation) {
            case LOCK_SH:
                return $lock->acquireRead(true);

            case LOCK_EX:
                return $lock->acquire(true);

            case LOCK_UN:
                $lock->release();

                return true;

            case LOCK_SH | LOCK_NB:
                return $lock->acquireRead();

            case LOCK_EX | LOCK_NB:
                return $lock->acquire();
        }

        return false;
    }

    public const METADATA_COMMAND = 'stream_metadata';

    /** @param mixed $value */
    public function stream_metadata(string $path, int $option, $value): bool
    {
        $this->current->setPath($path);
        $filesystem = $this->current->filesystem;
        $file = $this->current->file;

        switch ($option) {
            case STREAM_META_ACCESS:
                if (!is_int($value)) {
                    /* @phpstan-ignore-next-line */
                    $value = (int) $value;
                }

                $converter = new PortableVisibilityConverter();
                $visibility = is_dir($path) ? $converter->inverseForDirectory($value) : $converter->inverseForFile($value);

                try {
                    $filesystem->setVisibility($file, $visibility);
                } catch (FilesystemException $e) {
                    if (!$this->current->ignoreVisibilityErrors()) {
                        return $this->triggerError(UnableToChangePermissionsException::atLocation(
                            self::METADATA_COMMAND,
                            $this->current->path,
                            decoct($value),
                            $e
                        ));
                    }
                }

                return true;

            case STREAM_META_TOUCH:
                try {
                    if (!$filesystem->fileExists($file)) {
                        $filesystem->write($file, '');
                    }
                } catch (FilesystemException $e) {
                    return $this->triggerError(UnableToWriteException::atLocation(
                        self::METADATA_COMMAND,
                        $this->current->path,
                        $e
                    ));
                }

                return true;

            default:
                return false;
        }
    }
}
