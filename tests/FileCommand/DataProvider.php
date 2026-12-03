<?php
/*
 * This file is part of the flysystem-stream-wrapper package.
 */

namespace Codementality\FlysystemStreamWrapper\Tests\FileCommand;

trait DataProvider
{
    /** @return array<array<bool>> */
    public static function trueFalseProvider(): array
    {
        return [[true], [false]];
    }

    /** @return array<array<string>> */
    public static function readOnlyModeProvider(): array
    {
        return [['r'], ['rb']];
    }

    /** @return array<array<string>> */
    public static function writeOnlyModeProvider(): array
    {
        return [['w'], ['a'], ['c']];
    }

    /** @return array<array<string>> */
    public static function exclusiveWriteOnlyModeProvider(): array
    {
        return [['x']];
    }

    /** @return array<array<string>> */
    public static function readWriteModeProvider(): array
    {
        return [['r+'], ['w+'], ['a+'], ['c+']];
    }

    /** @return array<array<string>> */
    public static function exclusiveReadWriteModeProvider(): array
    {
        return [['x+']];
    }
}
