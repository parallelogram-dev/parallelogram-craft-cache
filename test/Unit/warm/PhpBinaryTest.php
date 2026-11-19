<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use parallelogram\cache\warm\PhpBinary;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(PhpBinary::class)]
#[Group('unit')]
final class PhpBinaryTest extends TestCase
{
    /**
     * @return array<string, array{string, string, string, string}>
     */
    public static function binaries(): array
    {
        return [
            'configured wins'                => ['/opt/php/bin/php', 'cli', '/usr/bin/php', '/opt/php/bin/php'],
            'the running command-line PHP'   => ['', 'cli', '/usr/bin/php8.3', '/usr/bin/php8.3'],
            'php on the PATH under PHP-FPM'  => ['', 'fpm-fcgi', '/usr/sbin/php-fpm', 'php'],
            'php when the binary is unknown' => ['', 'cli', '', 'php'],
        ];
    }

    #[Test]
    #[DataProvider('binaries')]
    public function choosesTheBinary(string $configured, string $sapi, string $binary, string $expected): void
    {
        static::assertSame($expected, PhpBinary::resolve($configured, $sapi, $binary));
    }
}
