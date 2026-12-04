# Flysystem Stream Wrapper

This package provides a stream wrapper for Flysystem V3.

This package is a fork and update of [m2mtech/flysystem-stream-wrapper](https://github.com/m2mtech/flysystem-stream-wrapper)

The updates that were made have been recorded in [CHANGELOG.md], and are summarized below:

* Update application for compatibility with PHP 8.4+ (PHP 8.4 and 8.5)
* Update tests for compatibility with PHPUnit 11.5+ (PHPUnit 11.5 and 12.0)
* Refactoring of tests to make them more efficient, and to replace some libraries with some better suited for testing purposes.
* Expanded test coverage (coverage was excellent before, and stands at about 98% currently (excluding trivial Exception classes))


This package is a continuation of `m2mtech/flysystem-stream-wrapper`, but it is **not** a drop-in namespace replacement: the PHP namespace has been rebranded from `M2MTech\FlysystemStreamWrapper` to `Codementality\FlysystemStreamWrapper`. Code referencing the old namespace must be updated.

---

## Flysystem V1

If you're looking for Flysystem 1.x support, check out the [twistor/flysystem-stream-wrapper](https://github.com/twistor/flysystem-stream-wrapper).

## Installation

```bash
composer require codementality/flysystem-streamwrapper
```

## Usage

```php
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;

$filesystem = new Filesystem(new LocalFilesystemAdapter('/some/path'));
FlysystemStreamWrapper::register('fly', $filesystem);

file_put_contents('fly://filename.txt', $content);
mkdir('fly://happy_thoughts');

FlysystemStreamWrapper::unregister('fly');
```

The stream wrapper implements [`symfony/lock`](https://symfony.com/doc/current/components/lock.html) due to Flysystem V2 not supporting locking. By default, file locking using `/tmp` is used, but you can adjust this through configuration:

```php
FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::LOCK_STORE => 'flock:///tmp',
    FlysystemStreamWrapper::LOCK_TTL => 300,
]);
```

### Handling Visibility Issues

Some adaptors might throw exceptions when dealing with visibility. If you encounter such issues, configure the stream wrapper to bypass them:

```php
FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::IGNORE_VISIBILITY_ERRORS => true,
]);
```

### Addressing Directory Issues (`file_exists` / `is_dir`)

Some adaptors might not return dates for the last modified attribute for directories. In such cases, you can enable emulation to achieve the desired behavior:

```php
FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::EMULATE_DIRECTORY_LAST_MODIFIED => true,
]);
```

### File ownership (`fileowner`, `is_readable`, `is_writable`)

The wrapper synthesizes `stat()` results itself, so ownership is reported from configuration only. Unconfigured schemes report `-1` (unknown).

`is_writable()` and `is_readable()` on stream wrappers select the mode-bit triplet by matching the reported `uid`/`gid` against the current process, so for correct results the configured ownership must reflect the user PHP actually runs as.

Set them statically:

```php
FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::UID => 1000,
    FlysystemStreamWrapper::GID => 1000,
]);
```

Or provide them through an **ownership provider**, resolved once at registration time. Accepted forms: a class-string or instance implementing `OwnershipProviderInterface` (its static `getOwnership(): array{0: int, 1: int}` returns `[uid, gid]`), or a callable returning the same pair:

```php
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;
use Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipProviderInterface;

class MyOwnershipProvider implements OwnershipProviderInterface
{
    public static function getOwnership(): array
    {
        return [posix_getuid(), posix_getgid()];
    }
}

FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::OWNERSHIP_PROVIDER => MyOwnershipProvider::class,
]);
```

Explicit `UID`/`GID` values take precedence over a provider.

Two providers ship with the package:

- `Codementality\FlysystemStreamWrapper\UserGuesser\UserGuesser` (from the `codementality/flysystem-user-guesser` sub-split package) determines the uid/gid the process creates files with by inspecting a freshly created temporary file, falling back to `getmyuid()`/`getmygid()`.
- `Codementality\FlysystemStreamWrapper\OwnershipProvider\FallbackUserGuesser` skips the probe and always reports the script's own uid/gid.

### Ownership metadata (chown/chgrp)

`chown()` and `chgrp()` on a scheme work only where the underlying adapter can apply them — e.g. a local filesystem or an SFTP server, not an S3 bucket. Register an **ownership metadata handler** per protocol: an instance or class-string implementing `Codementality\FlysystemStreamWrapper\OwnershipProvider\OwnershipMetadataInterface`, or a callable receiving `($location, $option, $value)` — the same arguments the stream wrapper received — and returning a bool:

```php
use Codementality\FlysystemStreamWrapper\FlysystemStreamWrapper;

FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::OWNERSHIP_METADATA => static fn (string $location, int $option, int|string $value): bool => chown($localRoot.'/'.$location, $value),
]);
```

The handler is resolved and validated once at registration time (invalid values are rejected atomically, before any state is stored). Without a handler — or when the handler fails or throws — the call degrades gracefully: an `E_USER_WARNING` with the path and the underlying reason, and the PHP function returns `false`.

Alternatively, access the parameters for [`PortableVisibilityConverter`](https://flysystem.thephpleague.com/docs/usage/unix-visibility/) directly:

```php
FlysystemStreamWrapper::register('fly', $filesystem, [
    FlysystemStreamWrapper::VISIBILITY_FILE_PUBLIC => 0644,
    FlysystemStreamWrapper::VISIBILITY_FILE_PRIVATE => 0600,
    FlysystemStreamWrapper::VISIBILITY_DIRECTORY_PUBLIC => 0755,
    FlysystemStreamWrapper::VISIBILITY_DIRECTORY_PRIVATE => 0700,
    FlysystemStreamWrapper::VISIBILITY_DEFAULT_FOR_DIRECTORIES => Visibility::PRIVATE,
]);
```

## Testing

This package was developed using PHP 8.4 and has been tested for compatibility with PHP versions 8.4 through 8.5.

To test:

```bash
composer test        # the wrapper's own test suite
composer test-all    # the full suite, including the UserGuesser sub-split package's tests
```

The `UserGuesser` ownership provider is developed as a sub-split (`codementality/flysystem-user-guesser`); within this repository it lives under `src/UserGuesser/` and its tests run through `composer test-all`.

## Changelog

For information on recent changes, refer to the [CHANGELOG](CHANGELOG.md).
For historical changes from the original package, refer to [CHANGELOG_M2MTECH](CHANGELOG_M2MTECH.md).

## Credits

- Forked from [m2mtech/flysystem-stream-wrapper].  Much appreciation extended to [Martin Mandl](https://githb.com/m2mtech), for an excellently written application.
- This package was inspired by [twistor/flysystem-stream-wrapper](https://github.com/twistor/flysystem-stream-wrapper). Many thanks to [Chris Leppanen](https://github.com/twistor).

## License

Licensed under the MIT License. See the [License File](LICENSE.md) for more details.
