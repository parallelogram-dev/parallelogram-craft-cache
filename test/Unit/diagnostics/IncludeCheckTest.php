<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\diagnostics;

use parallelogram\cache\diagnostics\Check;
use parallelogram\cache\diagnostics\CheckStatus;
use parallelogram\cache\diagnostics\IncludeCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversClass(IncludeCheck::class)]
#[CoversClass(Check::class)]
#[Group('unit')]
final class IncludeCheckTest extends TestCase
{
    /**
     * @return array<string, array{string|null, CheckStatus}>
     */
    public static function provideFlags(): array
    {
        return [
            'nginx has the include'                  => ['1', CheckStatus::Ok],
            'nginx passes an empty flag'             => ['', CheckStatus::Warning],
            'nginx passes something else'            => ['0', CheckStatus::Warning],
            'the PHP location passes nothing at all' => [null, CheckStatus::Info],
        ];
    }

    #[Test]
    #[DataProvider('provideFlags')]
    public function judgesTheIncludeFromTheFlagNginxPassed(?string $flag, CheckStatus $expected): void
    {
        static::assertSame($expected, IncludeCheck::of($flag)->status);
    }

    #[Test]
    public function saysWhatToAddWhenNginxPassesNothing(): void
    {
        static::assertStringContainsString(
            'fastcgi_param P_CACHE_INCLUDE $p_cache_include;',
            IncludeCheck::of(null)->message,
        );
    }
}
