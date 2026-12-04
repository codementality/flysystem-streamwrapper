<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Flysystem;

use Iterator;
use IteratorIterator;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use League\Flysystem\WhitespacePathNormalizer;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\CouldNotRemoveDirectoryException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\DirectoryExistsException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\DirectoryNotFoundException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\FileNotFoundException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\InvalidStreamModeException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\CouldNotDeleteFileException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\DirectoryNotEmptyException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\IsDirectoryException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\IsNotDirectoryException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\RootDirectoryException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\StatFailedException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\UnableToChangePermissionsException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\UnableToCreateDirectoryException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\UnableToReadException;
use Codementality\FlysystemStreamWrapper\Flysystem\Exception\UnableToWriteException;
use Codementality\FlysystemStreamWrapper\Drupal\PhpStreamWrapperInterface;
use Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapperOptions;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface;
use Symfony\Component\Lock\Key;
use Symfony\Component\Lock\Lock;
use Symfony\Component\Lock\Store\StoreFactory;
use Throwable;
use TypeError;

/**
 * Abstract base for PHP stream wrappers backed by a Flysystem filesystem.
 *
 * Holds all stream-handling behaviour. The standalone wrapper for this
 * package is the final Flysystem\StreamWrapper; the Drupal module's stream
 * wrapper also extends this base as a thin shell — untyped delegating
 * overrides satisfying Drupal's StreamWrapperInterface plus the
 * Drupal-specific methods. See DRUPAL_MODULE_ARCHITECTURE.md.
 */
abstract class StreamWrapperBase implements PhpStreamWrapperInterface
{
    public const URL_STAT_COMMAND = 'url_stat';

    protected const STATS_ZERO = [0, 'dev', 1, 'ino', 3, 'nlink', 6, 'rdev'];
    protected const STATS_MODE = [2, 'mode'];
    protected const STATS_SIZE = [7, 'size'];
    protected const STATS_TIME = [8, 'atime', 9, 'mtime', 10, 'ctime'];
    protected const STATS_MINUS_ONE = [11, 'blksize', 12, 'blocks'];

    /** @var FileData */
    protected $current;

    /** @var resource */
    public $context;

    public function __construct(?FileData $current = null)
    {
        $this->current = $current ?? new FileData();
    }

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

    public const STAT_COMMAND = 'stream_stat';

    /** @return array<int|string,int|string>|false */
    public function stream_stat(): array|false
    {
        try {
            return $this->getStat();
        } catch (Throwable $e) {
            $this->triggerError(StatFailedException::atLocation(self::STAT_COMMAND, $this->current->path, $e));

            return false;
        }
    }

    /** @return array<int|string,int|string>|false */
    public function url_stat(string $path, int $flags): array|false
    {
        $this->current->setPath($path);

        try {
            return $this->getStat();
        } catch (Throwable $e) {
            if (($flags & STREAM_URL_STAT_QUIET) !== 0) {
                return false;
            }

            $this->triggerError(StatFailedException::atLocation(self::URL_STAT_COMMAND, $path, $e));

            return false;
        }
    }

    /**
     * @return array<int|string,int|string>|false
     *
     * @throws FilesystemException
     */
    protected function getStat()
    {
        $stats = [];

        if ($this->current->workOnLocalCopy && is_resource($this->current->handle)) {
            $stats = fstat($this->current->handle);
            if (!$stats) {
                return false;
            }

            if ($this->current->filesystem->fileExists($this->current->file)) {
                [$mode, $size, $time] = $this->getRemoteStats();

                unset($size);
            }
        } else {
            [$mode, $size, $time] = $this->getRemoteStats();
        }

        foreach (self::STATS_ZERO as $key) {
            $stats[$key] = 0;
        }

        foreach (self::STATS_MINUS_ONE as $key) {
            $stats[$key] = -1;
        }

        if (isset($mode)) {
            foreach (self::STATS_MODE as $key) {
                $stats[$key] = $mode;
            }
        }

        if (isset($size)) {
            foreach (self::STATS_SIZE as $key) {
                $stats[$key] = $size;
            }
        }

        if (isset($time)) {
            foreach (self::STATS_TIME as $key) {
                $stats[$key] = $time;
            }
        }

        $stats['uid'] = $stats[4] = $this->statOwnershipValue($this->current->config[StreamWrapperOptions::UID] ?? null);
        $stats['gid'] = $stats[5] = $this->statOwnershipValue($this->current->config[StreamWrapperOptions::GID] ?? null);

        return $stats;
    }

    /** @param mixed $value */
    protected function statOwnershipValue($value): int
    {
        return null === $value ? -1 : $this->intOption($value);
    }

    /** @param mixed $value */
    protected function intOption($value): int
    {
        return is_scalar($value) ? (int) $value : 0;
    }

    /** @param mixed $value */
    protected function stringOption($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** @param mixed $value */
    protected function floatOption($value): float
    {
        return is_scalar($value) ? (float) $value : 0.0;
    }

    /**
     * @throws FilesystemException
     *
     * @return array<int,int>
     */
    public function getRemoteStats(): array
    {
        $converter = new PortableVisibilityConverter(
            $this->intOption($this->current->config[StreamWrapperOptions::VISIBILITY_FILE_PUBLIC]),
            $this->intOption($this->current->config[StreamWrapperOptions::VISIBILITY_FILE_PRIVATE]),
            $this->intOption($this->current->config[StreamWrapperOptions::VISIBILITY_DIRECTORY_PUBLIC]),
            $this->intOption($this->current->config[StreamWrapperOptions::VISIBILITY_DIRECTORY_PRIVATE]),
            $this->stringOption($this->current->config[StreamWrapperOptions::VISIBILITY_DEFAULT_FOR_DIRECTORIES])
        );

        try {
            $visibility = $this->current->filesystem->visibility($this->current->file);
        } catch (UnableToRetrieveMetadata | TypeError $e) {
            if (!$this->current->ignoreVisibilityErrors()) {
                throw $e;
            }

            $visibility = Visibility::PUBLIC;
        }

        $mode = 0;
        $size = 0;
        $lastModified = 0;

        try {
            if ('directory' === $this->current->filesystem->mimeType($this->current->file)) {
                [$mode, $size, $lastModified] = $this->getRemoteDirectoryStats($converter, $visibility);
            } else {
                [$mode, $size, $lastModified] = $this->getRemoteFileStats($converter, $visibility);
            }
        } catch (UnableToRetrieveMetadata $e) {
            if ($this->current->filesystem->directoryExists($this->current->file)) {
                [$mode, $size, $lastModified] = $this->getRemoteDirectoryStats($converter, $visibility);
            } elseif ($this->current->filesystem->fileExists($this->current->file)) {
                [$mode, $size, $lastModified] = $this->getRemoteFileStats($converter, $visibility);
            } else {
                throw $e;
            }
        }

        return [$mode, $size, $lastModified];
    }

    /**
     * @return array<int, int>
     *
     * @throws FilesystemException
     */
    protected function getRemoteDirectoryStats(PortableVisibilityConverter $converter, string $visibility): array
    {
        $mode = 040000 + $converter->forDirectory($visibility);
        $size = 0;

        $lastModified = $this->getRemoteDirectoryLastModified();

        return [$mode, $size, $lastModified];
    }

    /**
     * @return array<int, int>
     *
     * @throws FilesystemException
     */
    protected function getRemoteFileStats(PortableVisibilityConverter $converter, string $visibility): array
    {
        $mode = 0100000 + $converter->forFile($visibility);
        $size = $this->current->filesystem->fileSize($this->current->file);
        $lastModified = $this->current->filesystem->lastModified($this->current->file);

        return [$mode, $size, $lastModified];
    }

    /**
     * @throws FilesystemException
     */
    protected function getRemoteDirectoryLastModified(): int
    {
        if (!$this->current->emulateDirectoryLastModified()) {
            return $this->current->filesystem->lastModified($this->current->file);
        }

        $lastModified = 0;
        $listing = $this->current->filesystem->listContents($this->current->file)->getIterator();
        $dirListing = $listing instanceof Iterator ? $listing : new IteratorIterator($listing);

        /** @var FileAttributes $item */
        foreach ($dirListing as $item) {
            $lastModified = max($lastModified, $item->lastModified());
        }

        return $lastModified;
    }

    public function triggerError(Throwable $e): bool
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

        try {
            $store = StoreFactory::createStore(
                $this->stringOption($this->current->config[StreamWrapperOptions::LOCK_STORE])
            );
            $lock = new Lock(
                $this->current->lockKey,
                $store,
                $this->floatOption($this->current->config[StreamWrapperOptions::LOCK_TTL]),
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
        } catch (Throwable $e) {
            trigger_error(
                'stream_lock('.$this->current->path.'): '.$this->collectErrorMessage($e),
                E_USER_WARNING
            );

            return false;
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
            case STREAM_META_OWNER:
            case STREAM_META_OWNER_NAME:
            case STREAM_META_GROUP:
            case STREAM_META_GROUP_NAME:
                return $this->changeOwnershipMetadata($file, $option, $value);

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

    /** @param mixed $value */
    protected function changeOwnershipMetadata(string $file, int $option, $value): bool
    {
        if (!is_int($value) && !is_string($value)) {
            trigger_error(
                'stream_metadata('.$this->current->path.'): unsupported ownership metadata value type',
                E_USER_WARNING
            );

            return false;
        }

        $handler = $this->current->config[StreamWrapperOptions::OWNERSHIP_METADATA] ?? null;

        try {
            if ($handler instanceof OwnershipMetadataInterface) {
                $changed = STREAM_META_GROUP === $option || STREAM_META_GROUP_NAME === $option
                    ? $handler->changeGroup($file, $value)
                    : $handler->changeOwner($file, $value);
            } elseif (is_callable($handler)) {
                $changed = $handler($file, $option, $value);
            } else {
                trigger_error(
                    'stream_metadata('.$this->current->path.'): ownership metadata is not configured for this scheme',
                    E_USER_WARNING
                );

                return false;
            }
        } catch (Throwable $e) {
            trigger_error(
                'stream_metadata('.$this->current->path.'): '.$this->collectErrorMessage($e),
                E_USER_WARNING
            );

            return false;
        }

        if (!$changed) {
            trigger_error(
                'stream_metadata('.$this->current->path.'): unable to change ownership metadata',
                E_USER_WARNING
            );

            return false;
        }

        return true;
    }

    public const OPEN_COMMAND = 'stream_open';

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->current->setPath($path);
        $filesystem = $this->current->filesystem;
        $file = $this->current->file;

        if (!preg_match('/^[rwacx](\+b?|b\+?)?$/', $mode)) {
            return $this->triggerError(InvalidStreamModeException::atLocation(
                self::OPEN_COMMAND,
                $this->current->path,
                $mode
            ));
        }

        $this->current->writeOnly = !strpos($mode, '+');
        try {
            if ('r' === $mode[0] && $this->current->writeOnly) {
                $this->current->handle = $filesystem->readStream($file);
                $this->current->workOnLocalCopy = false;
                $this->current->writeOnly = false;
            } else {
                $this->current->handle = fopen('php://temp', 'w+b');
                $this->current->workOnLocalCopy = true;

                if ('w' !== $mode[0] && $filesystem->fileExists($file)) {
                    if ('x' === $mode[0]) {
                        throw UnableToWriteException::atLocation(self::OPEN_COMMAND, $this->current->path);
                    }

                    $result = false;
                    if (is_resource($this->current->handle)) {
                        $result = stream_copy_to_stream($filesystem->readStream($file), $this->current->handle);
                    }
                    if (!$result) {
                        throw UnableToWriteException::atLocation(self::OPEN_COMMAND, $this->current->path);
                    }
                }
            }

            $this->current->alwaysAppend = 'a' === $mode[0];
            if (is_resource($this->current->handle) && !$this->current->alwaysAppend) {
                @rewind($this->current->handle);
            }
        } catch (FilesystemException $e) {
            if (($options & STREAM_REPORT_ERRORS) !== 0) {
                return $this->triggerError(UnableToReadException::atLocation(
                    self::OPEN_COMMAND,
                    $this->current->path,
                    $e
                ));
            }

            return false;
        }

        if ($this->current->handle && $options & STREAM_USE_PATH) {
            $openedPath = $path;
        }

        if (is_resource($this->current->handle)) {
            return true;
        }

        if (($options & STREAM_REPORT_ERRORS) !== 0) {
            return $this->triggerError(FileNotFoundException::atLocation(self::OPEN_COMMAND, $this->current->path));
        }

        return false;
    }

    public const OPENDIR_COMMAND = 'dir_opendir';

    /** @noinspection PhpUnusedParameterInspection */
    public function dir_opendir(string $path, int $options): bool
    {
        $this->current->setPath($path);
        try {
            $this->getDir();
        } catch (FilesystemException $e) {
            return $this->triggerError(
                DirectoryNotFoundException::atLocation(self::OPENDIR_COMMAND, $path, $e)
            );
        }

        $valid = @is_dir($path);
        if (!$valid) {
            return $this->triggerError(
                DirectoryNotFoundException::atLocation(self::OPENDIR_COMMAND, $path)
            );
        }

        return true;
    }

    /** @throws FilesystemException */
    public function getDir(): void
    {
        $listing = $this->current->filesystem->listContents($this->current->file)->getIterator();
        $this->current->dirListing = $listing instanceof Iterator ? $listing : new IteratorIterator($listing);
    }

    /** @return string|false */
    public function dir_readdir(): string|false
    {
        if (!$this->current->dirListing->valid()) {
            return false;
        }

        $item = $this->current->dirListing->current();

        $this->current->dirListing->next();

        return basename($item->path());
    }

    public function dir_rewinddir(): bool
    {
        try {
            $this->getDir();
        } catch (FilesystemException $e) {
            return $this->triggerError($e);
        }

        return true;
    }

    public const UNLINK_COMMAND = 'unlink';

    public function unlink(string $path): bool
    {
        $this->current->setPath($path);

        if (!file_exists($this->current->path)) {
            return $this->triggerError(FileNotFoundException::atLocation(self::UNLINK_COMMAND, $this->current->path));
        }

        try {
            $this->current->filesystem->delete($this->current->file);

            return true;
        } catch (FilesystemException $e) {
            return $this->triggerError(
                CouldNotDeleteFileException::atLocation(self::UNLINK_COMMAND, $this->current->path, $e)
            );
        }
    }

    public const RENAME_COMMAND = 'rename';

    public function rename(string $path_from, string $path_to): bool
    {
        $this->current->setPath($path_from);

        $errorLocation = $path_from.','.$path_to;
        if (!file_exists($path_from)) {
            return $this->triggerError(FileNotFoundException::atLocation(self::RENAME_COMMAND, $errorLocation));
        }

        if (file_exists($path_to)) {
            if (is_file($path_from) && is_dir($path_to)) {
                return $this->triggerError(
                    IsDirectoryException::atLocation(self::RENAME_COMMAND, $errorLocation)
                );
            }
            if (is_dir($path_from) && is_file($path_to)) {
                return $this->triggerError(
                    IsNotDirectoryException::atLocation(self::RENAME_COMMAND, $errorLocation)
                );
            }
        }

        try {
            $this->current->filesystem->move($this->current->file, FileData::getFile($path_to));

            return true;
        } catch (FilesystemException $e) {
            return $this->triggerError(
                DirectoryNotEmptyException::atLocation(self::RENAME_COMMAND, $errorLocation, $e)
            );
        }
    }

    public const MKDIR_COMMAND = 'mkdir';

    /** @noinspection PhpUnusedParameterInspection */
    public function mkdir(string $path, int $mode, int $options): bool
    {
        if (file_exists($path)) {
            return $this->triggerError(DirectoryExistsException::atLocation(self::MKDIR_COMMAND, $path));
        }

        $this->current->setPath($path);

        try {
            $visibility = new PortableVisibilityConverter();
            $config = [
                Config::OPTION_VISIBILITY => $visibility->inverseForDirectory($mode),
            ];
            $this->current->filesystem->createDirectory($this->current->file, $config);

            return true;
        } catch (FilesystemException $e) {
            return $this->triggerError(
                UnableToCreateDirectoryException::atLocation(self::MKDIR_COMMAND, $path, $e)
            );
        }
    }

    public const RMDIR_COMMAND = 'rmdir';

    public function rmdir(string $path, int $options): bool
    {
        $this->current->setPath($path);

        $n = new WhitespacePathNormalizer();
        $n->normalizePath($this->current->file);
        if ('' === $n->normalizePath($this->current->file)) {
            return $this->triggerError(
                RootDirectoryException::atLocation(self::RMDIR_COMMAND, $this->current->path)
            );
        }

        if (($options & STREAM_MKDIR_RECURSIVE) !== 0) {
            return $this->deleteDirectory();
        }

        try {
            $listing = $this->current->filesystem->listContents($this->current->file);
        } catch (FilesystemException $e) {
            return $this->triggerError(
                DirectoryNotEmptyException::atLocation(self::RMDIR_COMMAND, $this->current->path)
            );
        }

        foreach ($listing as $ignored) {
            return $this->triggerError(
                DirectoryNotEmptyException::atLocation(self::RMDIR_COMMAND, $this->current->path)
            );
        }

        return $this->deleteDirectory();
    }

    protected function deleteDirectory(): bool
    {
        try {
            $this->current->filesystem->deleteDirectory($this->current->file);

            return true;
        } catch (FilesystemException $e) {
            return $this->triggerError(
                CouldNotRemoveDirectoryException::atLocation(self::RMDIR_COMMAND, $this->current->path, $e)
            );
        }
    }
}
