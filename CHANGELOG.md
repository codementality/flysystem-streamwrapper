# Changelog (2026 Dec 4)

All notable changes to this project are documented here.

This file carries the complete release history. The **[Unreleased]** section records everything done
in this project since the fork. Entries **1.0.0 – 1.4.0** are the prior maintainer's records,
reproduced for continuity; the fork point is **1.4.1** (`m2mtech/flysystem-stream-wrapper`). The
original maintainer file is retained, unmodified, as [CHANGELOG_M2MTECH.md](CHANGELOG_M2MTECH.md)
for historical context.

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
