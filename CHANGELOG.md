# Changelog (2026 Dec 4)

All notable changes to this project are documented here.

This file carries the complete release history. The **[Unreleased]** section records everything done
in this project since the fork. Entries **1.0.0 – 1.4.0** are the prior maintainer's records,
reproduced for continuity; the fork point is **1.4.1** (`m2mtech/flysystem-stream-wrapper`). The
original maintainer file is retained, unmodified, as [CHANGELOG_M2MTECH.md](CHANGELOG_M2MTECH.md)
for historical context.

## [Unreleased]

A structural refactor of `StreamWrapper` to prepare the class for use as the stream wrapper of a
Drupal module: every `Flysystem\StreamCommand\*` class was merged into `StreamWrapper` as instance
methods, and the `__call()` magic dispatch and all static command methods were eliminated. The
refactor was carried out as a sequence of atomic, individually-green commits — one merged command
per commit — so each step is reviewable in isolation. Production behaviour is preserved apart from
one warning-message nuance noted under **Changed**.

This was followed by the ownership-provider restructure: automatic uid/gid detection was removed,
file ownership became an explicitly configurable concern (`ownership_provider`), the pluggable
components were decoupled into their own directories/packages, and the PHP namespace was rebranded
from `M2MTech\FlysystemStreamWrapper` to `Codementality\FlysystemStreamWrapper`.

The decoupling then continued with a registry seam (`FilesystemRegistryInterface` /
`StreamWrapperRegistryInterface`, consulted by `FileData` via the new `FileData::useRegistry()`)
and a standalone `OwnershipResolver`, so the upcoming Drupal module never needs to load the
`FlysystemStreamWrapper` registrar; its option-key constants moved to `StreamWrapperOptions`
(old names keep working, deprecated).

### Added

- **Ownership providers** — new `Codementality\FlysystemStreamWrapper\OwnershipProvider` component:
  `OwnershipProviderInterface` (static `getOwnership(): array{0: int, 1: int}` returning
  `[uid, gid]`) and the `ownership_provider` configuration option, accepted as an
  `OwnershipProviderInterface` class-string or instance, or a `callable(): array{0: int, 1: int}`.
  Providers are resolved exactly once, at registration time, and fill any `uid`/`gid` config
  values that are still unset; explicit static `uid`/`gid` values take precedence. Invalid
  providers are rejected with `InvalidArgumentException` before any state is stored —
  `register()` is atomic and leaves the registry untouched on failure.
- **`codementality/flysystem-user-guesser` sub-split package** — `UserGuesser` (the temp-file
  ownership probe, falling back to `getmyuid()`/`getmygid()`) is developed under
  `src/UserGuesser/` with colocated tests, packaged for separate publication to Packagist, and
  included here through a path repository. The package's full test run via `composer test-all`
  (`phpunit.full.xml`) covers it; `composer test` stays scoped to the wrapper itself.
- **`FallbackUserGuesser`** — now a shipped ownership-provider variant (no longer a test double):
  it skips the temp-file probe and always reports the script's own `getmyuid()`/`getmygid()`.
  Both providers extend the new abstract `OwnershipProvider\AbstractUserGuesser`, which
  implements `OwnershipProviderInterface` and declares the `readOwnership()` probe as the single
  extension point; the concrete variants know nothing of each other.
- **Contract copy `Codementality\FlysystemStreamWrapper\Drupal\PhpStreamWrapperInterface`** —
  a namespaced copy of Drupal core's `PhpStreamWrapperInterface` (stable since 2012; no changes
  after 2021), carrying strict signatures, which `StreamWrapperBase` implements. This turns any
  drift in the wrapper's PHP/Drupal method surface into a load-time failure. It also documents
  the forward-compatibility plan: Drupal's real interface is untyped, so the module's shell
  wrapper will widen the parameters in delegating overrides.
- **`EndToEndSmokeTest`** — eight focused tests driving the wrapper through real PHP stream
  functions (`file_put_contents`/`file_get_contents`, `fopen`/`fread`/`ftell`/`fseek`, `stat`,
  `mkdir`/`is_dir`/`scandir`, `rename`, `unlink`, `rmdir`, register/unregister) against a real
  `LocalFilesystemAdapter`, in a uniquely-namespaced temp directory per run. Intended as the
  foundation for a future adapter integration suite (S3, AsyncAws S3, SFTP).
- **`OwnershipResolver`** — provider resolution (class-string/instance/callable handling and
  `[uid, gid]` validation) extracted from the registrar's private `resolveOwnership()` into a
  standalone, injectable piece (`Codementality\FlysystemStreamWrapper\OwnershipResolver`);
  `FlysystemStreamWrapper::register()` delegates to it. Same accepted inputs, same exception
  messages; the registrar's public API is unchanged.
- **Registry seam** — `Flysystem\FilesystemRegistryInterface` (read-only `has()` /
  `getFilesystem()` / `getConfig()`, the seam `FileData` consumes),
  `Flysystem\StreamWrapperRegistryInterface` (adds atomic `register()`/`unregister()` — storing
  scheme data and calling `stream_wrapper_register()` in one operation, so half-registration is
  not expressible; `register()` takes pre-resolved config), and the shipped default
  `StaticFilesystemRegistry` (lookups read the registrar's static arrays; registration delegates
  to it). `FileData::setPath()` resolves protocols through the seam, swappable process-wide via
  the new `FileData::useRegistry()` — the hook the upcoming Drupal module uses to point the
  engine at its own registry service without loading `FlysystemStreamWrapper`. Standalone
  behaviour is unchanged.
- **Ownership metadata handler** — new `OwnershipProvider\OwnershipMetadataInterface` and the
  `ownership_metadata` option: `chown()`/`chgrp()` on a scheme now dispatch to a per-protocol
  handler (an `OwnershipMetadataInterface` instance or class-string, or a callable receiving
  `($location, $option, $value)`), resolved and validated once at registration (invalid values
  are rejected atomically). Adapters that can apply ownership — local filesystems, SFTP — supply
  a handler; the module's factory registers one for Local schemes. Previously these options
  silently returned `false`; without a handler (or on handler failure/throw) the call now emits
  an `E_USER_WARNING` with the path and reason and returns `false` — graceful degradation,
  consistent with the engine's error contract.

### Changed

- **BREAKING: namespace rebranded** — `M2MTech\FlysystemStreamWrapper` is now
  `Codementality\FlysystemStreamWrapper` across all classes, tests and the documented usage.
  Code referencing the old namespace must be updated; the composer `replace` mapping of
  `m2mtech/flysystem-stream-wrapper` is unchanged for install-level compatibility.
- **BREAKING: automatic uid/gid detection removed** — `register()` no longer guesses the
  process owner via `UserGuesser`. Ownership in synthesized `stat()` results now comes from
  configuration only: explicit `uid`/`gid` values, an `ownership_provider`, or the new default
  `-1` (unknown) where previously the process user was reported. The previous behaviour can be
  restored with `FlysystemStreamWrapper::OWNERSHIP_PROVIDER => UserGuesser::class`. Note that
  `is_writable()`/`is_readable()` on stream wrappers select the mode-bit triplet by matching the
  reported uid against the current process, so unconfigured schemes may report not-writable for
  files the process could write — configure ownership (statically or via a provider) when those
  semantics matter.
- **`StreamWrapper` split into base + final concrete** — all stream-handling behaviour moved to
  the new `abstract StreamWrapperBase` (implementing the contract copy above, with its members
  `protected` so subclasses can build on it: the `STATS_*` constants, `$current`, and the
  error helpers). The package's public wrapper is again `final class StreamWrapper extends
  StreamWrapperBase`; the Drupal module will extend `StreamWrapperBase` instead.   No external
  behaviour change — `Flysystem\StreamWrapper` keeps its name, namespace and full API.
- **Native return types** — `stream_stat()` and `url_stat()` now declare `array|false`, and
  `dir_readdir()` declares `string|false`, natively (previously docblock-only);
  `stream_cast()` stays docblock-typed (`resource` is not a legal native type keyword).
- **Pluggable components decoupled from the Flysystem core** — `src/Flysystem/` now contains
  only the engine (`StreamWrapperBase`, `FileData`, exceptions); the ownership seam lives in
  `src/OwnershipProvider/` and the probe provider in `src/UserGuesser/`, each with colocated
  tests (`src/*/tests/`) registered in `phpunit.xml`/`phpunit.full.xml` and their own
  `autoload-dev` PSR-4 mappings. `src/UserGuesser/` is the extract boundary for the sub-split.
- **Per-file copyright headers** — the upstream m2m attribution block was removed from all
  source, test and configuration files; attribution is preserved in `LICENSE.md` (and
  `src/UserGuesser/LICENSE.md`).
- **`StreamWrapper`** — every stream-wrapper operation is now a real, named public method
  (`stream_open()`, `stream_read()`, `url_stat()`, `stream_stat()`, `dir_opendir()`,
  `dir_readdir()`, `dir_rewinddir()`, `mkdir()`, `rmdir()`, `rename()`, `unlink()`,
  `stream_metadata()`, `stream_lock()`, and the rest); shared logic moved in as supporting
  methods (`getStat()`, `getRemoteStats()` public; `getDir()`, `deleteDirectory()`,
  `getRemoteDirectoryStats()`, `getRemoteFileStats()`, `getRemoteDirectoryLastModified()`,
  `collectErrorMessage()` protected; `triggerError()` public). The `__call()` dispatcher, the
  `@method url_stat(...)` doc tag, the `Flysystem\StreamCommand` namespace (20 command classes and
  the `ExceptionHandler` trait) are all gone — the class contains no magic and no static methods,
  and is ready to implement `Drupal\Core\StreamWrapper\StreamWrapperInterface`.
- **`stream_stat()`** no longer routes through `url_stat()`: a failing `stream_stat` warning now
  carries the `stream_stat` location instead of `url_stat` (all tests assert only the
  `Stat failed` substring; no functional change).
- **`StreamCommand` test suite** — rewritten to exercise `StreamWrapper`'s instance methods
  directly (`new StreamWrapper($current)` + the named method), preserving every assertion,
  data provider, mock expectation, and warning check; one test covering the removed `__call()`
  unknown-command edge path is obsolete and was dropped (suite: 364 → 363 tests, 1042 assertions,
  phpstan clean, plus the 8 smoke tests).

### Deprecated

- **`FlysystemStreamWrapper` option-key constants** — `LOCK_STORE`, `LOCK_TTL`,
  `OWNERSHIP_PROVIDER`, `IGNORE_VISIBILITY_ERRORS`, `EMULATE_DIRECTORY_LAST_MODIFIED`, `UID`,
  `GID`, the four `VISIBILITY_*` keys, `VISIBILITY_DEFAULT_FOR_DIRECTORIES` and
  `DEFAULT_CONFIGURATION` now alias the new
  `Codementality\FlysystemStreamWrapper\Flysystem\StreamWrapperOptions` equivalents and are
  marked `@deprecated`. Every old reference keeps working unchanged; new code should read the
  keys from `StreamWrapperOptions`, so engine code never has to load the registrar class.

## [Release v3.0.0]

A test-suite hardening pass ahead of the planned major refactor, together with three production bug
fixes (`StreamWrapper`, `StreamStatCommand`, `StreamReadCommand`). Apart from those fixes — see
**Fixed** — production behaviour is preserved; the bulk of the work raises the regression net that
guards the refactor.

### Added

- **Error/edge-path tests** for previously unverified branches across the stream commands and
  `StreamWrapper`: unknown-command dispatch, invalid resource handle, remote write failing after a
  local copy, copy failing for an existing file on an `a+` open, an unknown `stream_metadata`
  option, non-integer `STREAM_META_ACCESS` coercion, an unsupported lock operation, and
  `listContents()` throwing on the rewinddir and rmdir paths.
- **`capturingWarnings()`** test helper — records a `trigger_error()` warning without aborting the
  test, so a single test can assert both the warning message *and* the value returned after it.
- **`FallbackUserGuesser`** test double — forces the OS ownership probe to fail so the
  `getmyuid()`/`getmygid()` fallback branch is reachable in isolation.

### Changed

- **`UserGuesser`** — the OS ownership probe was extracted into a dedicated `readOwnership()` seam
  and the class members/methods widened to `protected`, letting the temp-file lookup and the
  fallback be tested independently. Behaviour for production callers is unchanged.
- **`RmdirCommand`** — removed a dead `StorageAttributes` type guard from the directory-empty check
  (`listContents()` always yields `StorageAttributes`); emptiness is now simply "any item present →
  `DirectoryNotEmptyException`".
- **Exception factories** (`StreamWrapperException`, `InvalidStreamModeException`,
  `UnableToChangePermissionsException`) — `atLocation()` now declares its `$previous` argument as an
  explicitly nullable `?Throwable` rather than an implicit nullable.
- **`StreamOpenTest`** — write-truncate modes (`w`/`w+`) now carry explicit `never()` expectations
  for `fileExists`/`readStream`, asserting the read helpers are not called on a write path.
- **Test-suite portability** — removed version-specific PHPUnit APIs and dead PHP-version
  conditional branches, so a single tree behaves identically across all supported PHP and PHPUnit
  versions, with no version-conditional code in production.

### Fixed

- **`StreamWrapper::stream_close()`** — skips `fclose()` when the handle is no longer a resource,
  avoiding an error after an adapter has already closed the stream itself (Issue #31).
- **`StreamStatCommand`** — `stat()` on a path that is neither an existing file nor an existing
  directory now re-throws the underlying `UnableToRetrieveMetadata` instead of silently continuing;
  the obsolete `method_exists('directoryExists')` guard was removed (Issue #32).
- **`StreamReadCommand`** — a non-positive read count (`$count < 1`) now returns an empty string
  immediately, instead of only guarding against a negative count.
- **`UserGuesser::getGID()`** — now triggers ownership detection before returning, instead of
  potentially returning an uninitialised group id when called on its own.
- **`StreamOpenTest::testExclusiveFailed`** — the second command run used a hardcoded `'rb'` mode
  instead of the data-provider `$mode`, routing it down the read branch (wrong exception plus a
  broken call count); it now uses `$mode`, matching the sibling `testWriteFailed`.

> The suite now runs with no skipped tests and exercises essentially every statement in `src/`.
> The only remaining gaps are two untriggerable OS-error guards inside `UserGuesser::readOwnership()`
> (`tempnam()`/`stat()` failure) and one rare `fstat()` failure in `StreamStatCommand`.

## [1.4.0] - 2023-12-18
- compatibility with symfony 7.x & php 8.3
- allow ecs 12.x
- added `EMULATE_DIRECTORY_LAST_MODIFIED`, thanks to @das-peter

## [1.3.3] - 2023-03-27
- fixed tests for phpunit v10

## [1.3.2] - 2023-03-21
- allow `bool` in `FlysystemStreamWrapper::register` configuration
- fixed phpunit deprecations  
- updated (c) dates

## [1.3.1] - 2022-08-12
- intercept TypeError when adapter returns null for visibility

## [1.3.0] - 2022-07-21
- adjusted uid & gid retrieval 
- added manual uid & gid setup
- allow to access parameters of [`PortableVisibilityConverter`](https://flysystem.thephpleague.com/docs/usage/unix-visibility/)
- fixed typo in const `IGNORE_VISIBILITY_ERRORS`

## [1.2.1] - 2022-06-10
- added intl for dev to fix ecs dependency
- fix for resources closed by flysystem prematurely

## [1.2.0] - 2022-06-04
- set current user uid & gid in stats

## [1.1.0] - 2022-05-05
- allow for adaptors closing the file handle themselves
- fixed broken directory detection caused by changed MimeType detection of [Flysystem 3.0.16](https://github.com/thephpleague/flysystem/compare/3.0.15...3.0.16)
- allow to ignore visibility errors

## [1.0.3] - 2022-01-21
- allow flysystem v3

## [1.0.2] - 2022-01-10
- replace section in [composer.json](composer.json)

## [1.0.1] - 2021-12-29
- compatibility with symfony 6.x
- skipped unit tests of locking for php8.1 till opis/closure is available in version 4.x (only used for testing)

## [1.0.0] - 2021-11-01
- Initial release 

[Unreleased]: https://github.com/codementality/flysystem-streamwrapper/compare/v1.4.1...HEAD
[1.4.0]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.3.3...v1.4.0
[1.3.3]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.3.2...v1.3.3
[1.3.2]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.3.1...v1.3.2
[1.3.1]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.3.0...v1.3.1
[1.3.0]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.0.3...v1.1.0
[1.0.3]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/m2mtech/flysystem-stream-wrapper/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/m2mtech/flysystem-stream-wrapper/releases/tag/v1.0.0
